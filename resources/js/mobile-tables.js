/* HP: tabel jadi kartu. Judul kolom disalin ke data-label (dipakai CSS .m-cards). */
export function initMobileTables() {
    document.querySelectorAll('main table:not(.pay-table)').forEach((table) => {
        const head = table.querySelector('thead tr:last-child');
        if (!head) return;
        const labels = [...head.children].map((th) => th.textContent.trim());
        table.classList.add('m-cards');
        table.querySelectorAll('tbody tr').forEach((tr) => { if (tr.children.length > 1) tr.classList.add('m-row'); });
        table.querySelectorAll('tbody tr, tfoot tr').forEach((tr) => {
            [...tr.children].forEach((td, i) => {
                if (td.colSpan > 1 || !labels[i]) return;
                if (td.dataset.label !== labels[i]) td.dataset.label = labels[i];
            });
        });
    });
}
