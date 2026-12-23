/* HP: tabel jadi kartu. Judul kolom disalin ke data-label (dipakai CSS .m-cards). */
export function initMobileTables() {
    document.querySelectorAll('main table:not(.pay-table)').forEach((table) => {
        const head = table.querySelector('thead tr:last-child');
        if (!head) return;
        const labels = [...head.children].map((th) => th.textContent.trim());
        table.classList.add('m-cards');
        // baris bisa dibuka/tutup (kecuali baris kosong atau baris berisi isian form)
        table.querySelectorAll('tbody tr').forEach((tr) => {
            if (tr.dataset.mRow || tr.children.length < 2 || tr.querySelector('input:not([type=hidden]), select, textarea')) return;
            tr.dataset.mRow = '1';
            tr.classList.add('m-row');
            tr.tabIndex = 0;
            tr.setAttribute('aria-expanded', 'false');
            const toggle = () => tr.setAttribute('aria-expanded', tr.classList.toggle('m-open'));
            tr.addEventListener('click', (e) => {
                if (window.innerWidth >= 768 || e.target.closest('a, button, label, form')) return;
                toggle();
            });
            tr.addEventListener('keydown', (e) => {
                if (e.target !== tr || (e.key !== 'Enter' && e.key !== ' ')) return;
                e.preventDefault();
                toggle();
            });
        });
        table.querySelectorAll('tbody tr, tfoot tr').forEach((tr) => {
            [...tr.children].forEach((td, i) => {
                if (td.colSpan > 1 || !labels[i]) return;
                if (td.dataset.label !== labels[i]) td.dataset.label = labels[i];
            });
        });
    });
}
