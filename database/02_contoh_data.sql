-- Opsional: data contoh pabrik furnitur untuk mencoba aplikasi.
-- Stok awal dimasukkan lewat menu "Barang masuk".
insert into inventory.warehouses (code, name, address) values
 ('GBB', 'Gudang Bahan Baku', 'Blok A'),
 ('GBJ', 'Gudang Barang Jadi', 'Blok C')
on conflict do nothing;

insert into inventory.suppliers (code, name, contact, phone) values
 ('SUP-01', 'CV Kayu Lestari', 'Bu Ratna', '0812-0000-0001'),
 ('SUP-02', 'PT Baut Perkasa', 'Pak Dimas', '0812-0000-0002')
on conflict do nothing;

insert into inventory.items (sku, name, kind, unit, min_stock) values
 ('BB-001', 'Papan kayu jati 2 m', 'bahan_baku', 'lembar', 100),
 ('BB-002', 'Sekrup 5 cm', 'bahan_baku', 'pcs', 2000),
 ('BB-003', 'Lem kayu', 'bahan_baku', 'kg', 25),
 ('SJ-001', 'Rangka kursi', 'setengah_jadi', 'unit', 20),
 ('BJ-001', 'Kursi makan jati', 'barang_jadi', 'unit', 30),
 ('SC-001', 'Mata gergaji 10 inci', 'suku_cadang', 'pcs', 5)
on conflict do nothing;
