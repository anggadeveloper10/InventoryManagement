-- Jalankan di Supabase: SQL Editor > New query > tempel > Run.
-- Semua tabel ada di schema "inventory" (bukan "public"), sehingga tidak
-- terbuka lewat REST API otomatis Supabase. Hanya API Go yang mengaksesnya.

begin;

create schema if not exists inventory;
set local search_path = inventory;

create table users (
    id            bigint generated always as identity primary key,
    name          text not null,
    email         text not null unique check (email = lower(email)),
    password_hash text not null,
    role          text not null check (role in ('admin','manajer','staf')),
    is_active     boolean not null default true,
    created_at    timestamptz not null default now()
);

create table warehouses (
    id        bigint generated always as identity primary key,
    code      text not null unique,
    name      text not null,
    address   text not null default '',
    is_active boolean not null default true
);

create table suppliers (
    id        bigint generated always as identity primary key,
    code      text not null unique,
    name      text not null,
    contact   text not null default '',
    phone     text not null default '',
    address   text not null default '',
    is_active boolean not null default true
);

create table items (
    id        bigint generated always as identity primary key,
    sku       text not null unique,
    name      text not null,
    kind      text not null check (kind in ('bahan_baku','setengah_jadi','barang_jadi','suku_cadang')),
    unit      text not null,
    min_stock numeric(14,3) not null default 0 check (min_stock >= 0),
    is_active boolean not null default true
);

create table purchase_orders (
    id           bigint generated always as identity primary key,
    number       text not null unique,
    supplier_id  bigint not null references suppliers,
    warehouse_id bigint not null references warehouses,
    status       text not null default 'draf'
                 check (status in ('draf','dipesan','sebagian','selesai','batal')),
    note         text not null default '',
    created_by   bigint not null references users,
    created_at   timestamptz not null default now()
);

create table purchase_order_lines (
    id           bigint generated always as identity primary key,
    po_id        bigint not null references purchase_orders on delete cascade,
    item_id      bigint not null references items,
    qty          numeric(14,3) not null check (qty > 0),
    price        numeric(16,2) not null default 0 check (price >= 0),
    qty_received numeric(14,3) not null default 0
                 check (qty_received >= 0 and qty_received <= qty),
    unique (po_id, item_id)
);

-- Satu dokumen = satu kejadian (barang masuk, keluar, atau pindah).
create table transactions (
    id              bigint generated always as identity primary key,
    number          text not null unique,
    kind            text not null check (kind in ('masuk','keluar','transfer')),
    reason          text not null,
    warehouse_id    bigint not null references warehouses,
    to_warehouse_id bigint references warehouses,
    po_id           bigint references purchase_orders,
    note            text not null default '',
    created_by      bigint not null references users,
    created_at      timestamptz not null default now(),
    check ((kind = 'transfer') = (to_warehouse_id is not null)),
    check (to_warehouse_id is distinct from warehouse_id)
);

create table stock_balances (
    item_id      bigint not null references items,
    warehouse_id bigint not null references warehouses,
    qty          numeric(14,3) not null default 0 check (qty >= 0),
    primary key (item_id, warehouse_id)
);

-- Kartu stok. Hanya bertambah; koreksi dilakukan dengan transaksi baru.
create table movements (
    id             bigint generated always as identity primary key,
    transaction_id bigint not null references transactions,
    item_id        bigint not null references items,
    warehouse_id   bigint not null references warehouses,
    qty            numeric(14,3) not null check (qty <> 0),
    balance_after  numeric(14,3) not null default 0,
    created_at     timestamptz not null default now()
);
create index on movements (item_id, id desc);
create index on movements (created_at);
create index on movements (transaction_id);

create sequence doc_number_seq;

create function apply_movement() returns trigger
language plpgsql set search_path = inventory as $$
declare
    current_qty numeric(14,3);
begin
    insert into stock_balances (item_id, warehouse_id, qty)
    values (new.item_id, new.warehouse_id, 0)
    on conflict do nothing;

    -- kunci baris saldo agar dua transaksi bersamaan tidak saling menimpa
    select qty into current_qty from stock_balances
     where item_id = new.item_id and warehouse_id = new.warehouse_id
       for update;

    if current_qty + new.qty < 0 then
        raise exception 'Stok % di % tidak cukup. Tersedia % %, diminta %.',
            (select name from items where id = new.item_id),
            (select name from warehouses where id = new.warehouse_id),
            trim_scale(current_qty),
            (select unit from items where id = new.item_id),
            trim_scale(-new.qty);
    end if;

    update stock_balances set qty = current_qty + new.qty
     where item_id = new.item_id and warehouse_id = new.warehouse_id;
    new.balance_after := current_qty + new.qty;
    return new;
end $$;

create trigger movements_apply before insert on movements
for each row execute function apply_movement();

-- Lapisan pengaman tambahan untuk Supabase.
alter table users                enable row level security;
alter table warehouses           enable row level security;
alter table suppliers            enable row level security;
alter table items                enable row level security;
alter table purchase_orders      enable row level security;
alter table purchase_order_lines enable row level security;
alter table transactions         enable row level security;
alter table stock_balances       enable row level security;
alter table movements            enable row level security;

commit;
