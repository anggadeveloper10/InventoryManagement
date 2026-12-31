const fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });

document.querySelector('.menu-toggle')?.addEventListener('click', (e) => {
    const open = document.body.classList.toggle('menu-open');
    e.currentTarget.setAttribute('aria-expanded', open);
});

document.querySelectorAll('.print').forEach((b) => b.addEventListener('click', () => window.print()));

document.querySelectorAll('form').forEach((form) => form.addEventListener('submit', (e) => {
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) return e.preventDefault();
    if (!form.hasAttribute('data-once')) return;
    if (form.dataset.sent) return e.preventDefault(); // cegah simpan dua kali
    form.dataset.sent = '1';
    form.querySelectorAll('button:not([type=button])').forEach((b) => (b.textContent = 'Menyimpan...'));
}));

const box = document.querySelector('.lines');
if (box) {
    const list = box.querySelector('.line-list');
    const source = document.querySelector('select.source');
    const available = JSON.parse(box.dataset.available);
    let next = list.children.length;

    // Tampilkan satuan dan stok tersedia di gudang asal.
    const refresh = () => list.querySelectorAll('.line').forEach((line) => {
        const option = line.querySelector('.item').selectedOptions[0];
        const hint = line.querySelector('.hint');
        const qty = line.querySelector('.qty');
        line.querySelector('.unit').textContent = option.value ? `(${option.dataset.unit})` : '';
        hint.textContent = '';
        hint.classList.remove('over');
        if (!Object.keys(available).length || !option.value || !source.value) return;
        const stock = available[source.value]?.[option.value] ?? 0;
        const over = Number(qty.value) > stock;
        hint.textContent = `Tersedia ${fmt.format(stock)} ${option.dataset.unit}` + (over ? '. Jumlah melebihi stok.' : '');
        hint.classList.toggle('over', over);
    });

    box.querySelector('.add-line').addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', box.querySelector('template').innerHTML.replaceAll('__N__', next++));
        list.lastElementChild.querySelector('select').focus();
        refresh();
    });
    list.addEventListener('click', (e) => {
        if (!e.target.matches('.remove-line')) return;
        if (list.children.length > 1) e.target.closest('.line').remove();
    });
    list.addEventListener('input', refresh);
    source?.addEventListener('change', refresh);
    refresh();
}
