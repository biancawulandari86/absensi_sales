/** Umpan balik saat form POST dikirim: spinner + cegah kirim dobel. */
export function initUx() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.method !== 'post' || form.target) return;
        if (form.dataset.sending) return e.preventDefault();
        if (e.defaultPrevented) return;
        form.dataset.sending = '1';
        e.submitter?.setAttribute('aria-busy', 'true');
    });
    // Kembali lewat tombol back: pulihkan
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-sending]').forEach((f) => delete f.dataset.sending);
        document.querySelectorAll('[aria-busy="true"]').forEach((b) => b.removeAttribute('aria-busy'));
    });
}
