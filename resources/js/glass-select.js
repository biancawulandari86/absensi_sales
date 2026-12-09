/*
 * Glass select (design.md > Dropdown).
 * Ganti tampilan <select> native jadi dropdown glass TANPA ubah view.
 * <select> asli tetap ada (tersembunyi) sehingga submit form, required, old(), x-model, event change tetap jalan.
 * Pencarian: panel otomatis punya kolom cari bila opsi >= SEARCH_MIN (mis. provinsi/kab/kecamatan). Paksa dengan data-search,
 * matikan dengan data-no-search.
 * Lewati: <select multiple>, <select data-native>, select di dalam [data-native-selects], dan select milik SweetAlert (.swal2-container).
 */
let current = null; // dropdown yang sedang terbuka
const SEARCH_MIN = 8; // jumlah opsi (di luar placeholder) mulai tampil kolom cari
const KEEP = /^(w-|mt-|mb-|ml-|mr-|mx-|my-|block$|inline|flex-1|grow|min-w|max-w|col-span|self-)/;

function enhance(select) {
    if (select.dataset.gsDone || select.multiple || select.hasAttribute('data-native') || select.closest('[data-native-selects]') || select.closest('.swal2-container')) return;
    select.dataset.gsDone = '1';

    const wrap = document.createElement('div');
    wrap.className = 'gs relative ' + [...select.classList].filter((c) => KEEP.test(c)).join(' ');
    if (!/\b(block|inline)/.test(wrap.className)) wrap.classList.add('block');
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);
    select.classList.add('gs-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'glass-input gs-btn';
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.setAttribute('aria-expanded', 'false');
    if (select.id) {
        const lbl = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
        if (lbl) { lbl.id = lbl.id || select.id + '-label'; btn.setAttribute('aria-labelledby', lbl.id); }
    }
    btn.innerHTML = '<span class="gs-label"></span><svg class="gs-caret" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8l5 5 5-5"/></svg>';
    wrap.appendChild(btn);

    const panel = document.createElement('div');
    panel.className = 'gs-panel glass-panel';
    panel.setAttribute('role', 'listbox');
    panel.hidden = true;
    wrap.appendChild(panel);

    const label = btn.querySelector('.gs-label');
    let items = [];
    let active = -1;
    let query = '';
    let search = null; // <input> cari (null bila opsi sedikit)
    let empty = null;  // teks "tidak ditemukan"

    const usable = (b) => !b.disabled && !b.hidden;

    function build() {
        panel.innerHTML = '';
        items = [];
        search = null;
        empty = null;
        const count = [...select.options].filter((o) => o.value !== '').length;
        const wantSearch = select.hasAttribute('data-search') || (!select.hasAttribute('data-no-search') && count >= SEARCH_MIN);
        if (wantSearch) {
            const bar = document.createElement('div');
            bar.className = 'gs-searchbar';
            search = document.createElement('input');
            search.type = 'text';
            search.className = 'gs-search';
            search.placeholder = 'Cari...';
            search.autocomplete = 'off';
            search.setAttribute('aria-label', 'Cari opsi');
            search.value = query;
            search.addEventListener('input', () => { query = search.value; filter(); });
            search.addEventListener('keydown', onKey);
            bar.appendChild(search);
            panel.appendChild(bar);
        }
        const add = (opt, parent) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'gs-opt';
            b.setAttribute('role', 'option');
            b.textContent = opt.textContent;
            b.disabled = opt.disabled;
            b.dataset.value = opt.value;
            b.addEventListener('click', () => choose(opt.value));
            parent.appendChild(b);
            items.push(b);
        };
        [...select.children].forEach((node) => {
            if (node.tagName === 'OPTGROUP') {
                const h = document.createElement('div');
                h.className = 'gs-group';
                h.textContent = node.label;
                panel.appendChild(h);
                [...node.children].forEach((o) => add(o, panel));
            } else if (node.tagName === 'OPTION') add(node, panel);
        });
        if (wantSearch) {
            empty = document.createElement('div');
            empty.className = 'gs-empty';
            empty.textContent = 'Tidak ditemukan';
            empty.hidden = true;
            panel.appendChild(empty);
        }
        sync();
        if (query) filter();
    }

    /** Saring opsi menurut kolom cari (cocok di bagian mana pun, tanpa peduli huruf besar/kecil). */
    function filter() {
        const q = query.trim().toLowerCase();
        items.forEach((b) => { b.hidden = !!q && !b.textContent.toLowerCase().includes(q) && b.dataset.value !== ''; });
        // placeholder (value kosong) ikut tersaring bila ada kata kunci
        items.forEach((b) => { if (b.dataset.value === '') b.hidden = !!q; });
        if (empty) empty.hidden = items.some((b) => !b.hidden);
        const first = items.findIndex(usable);
        items.forEach((b) => b.classList.remove('is-active'));
        active = -1;
        if (first >= 0) setActive(first);
        place();
    }

    /** Keyboard di kolom cari + tombol: panah, Enter, Escape. */
    function onKey(e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const dir = e.key === 'ArrowDown' ? 1 : -1;
            let i = active;
            do { i += dir; } while (items[i] && !usable(items[i]));
            if (items[i]) setActive(i);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (items[active] && usable(items[active])) choose(items[active].dataset.value);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            close();
            btn.focus();
        } else if (e.key === 'Tab') close();
    }

    function sync() {
        const opt = select.options[select.selectedIndex];
        label.textContent = opt ? opt.textContent : '';
        label.classList.toggle('gs-placeholder', !opt || opt.value === '');
        items.forEach((b) => {
            const sel = opt && b.dataset.value === opt.value;
            b.classList.toggle('is-selected', !!sel);
            b.setAttribute('aria-selected', sel ? 'true' : 'false');
        });
        btn.disabled = select.disabled;
    }

    function setActive(i) {
        items.forEach((b) => b.classList.remove('is-active'));
        const enabled = items.map((b, idx) => (usable(b) ? idx : -1)).filter((x) => x >= 0);
        if (!enabled.length) return;
        active = enabled.includes(i) ? i : enabled[0];
        items[active].classList.add('is-active');
        items[active].scrollIntoView({ block: 'nearest' });
    }

    function open() {
        if (select.disabled) return;
        if (current && current !== ctl) current.close();
        // panel dipindah ke <body> (portal): lolos dari stacking context kartu (backdrop-filter/transform) dan overflow-hidden
        document.body.appendChild(panel);
        panel.hidden = false;
        wrap.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
        place();
        current = ctl;
        if (search) {
            query = '';
            search.value = '';
            items.forEach((b) => { b.hidden = false; });
            if (empty) empty.hidden = true;
        }
        setActive(Math.max(0, items.findIndex((b) => b.classList.contains('is-selected'))));
        // fokus ke kolom cari hanya di perangkat dengan mouse (di HP keyboard layar menutupi daftar)
        if (search && window.matchMedia('(pointer: fine)').matches) search.focus({ preventScroll: true });
    }

    function place() {
        const r = btn.getBoundingClientRect();
        panel.style.minWidth = r.width + 'px';
        const ph = panel.offsetHeight;
        const pw = panel.offsetWidth;
        const up = window.innerHeight - r.bottom < ph + 12 && r.top > ph + 12;
        panel.style.top = (up ? Math.max(8, r.top - ph - 6) : r.bottom + 6) + 'px';
        panel.style.left = Math.min(Math.max(8, r.left), window.innerWidth - pw - 8) + 'px';
    }

    function close() {
        panel.hidden = true;
        wrap.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
        if (current === ctl) current = null;
    }

    const ctl = { close, place, panel };

    function choose(value) {
        select.value = value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
        close();
        btn.focus();
    }

    btn.addEventListener('click', () => (panel.hidden ? open() : close()));
    btn.addEventListener('keydown', (e) => {
        const isOpen = !panel.hidden;
        if (['ArrowDown', 'ArrowUp'].includes(e.key)) {
            e.preventDefault();
            if (!isOpen) return open();
            const dir = e.key === 'ArrowDown' ? 1 : -1;
            let i = active;
            do { i += dir; } while (items[i] && !usable(items[i]));
            if (items[i]) setActive(i);
        } else if ((e.key === 'Enter' || e.key === ' ') && isOpen) {
            e.preventDefault();
            if (items[active]) choose(items[active].dataset.value);
        } else if (e.key === 'Escape' && isOpen) {
            e.preventDefault();
            close();
        } else if (e.key === 'Tab') close();
        else if (e.key.length === 1 && /\S/.test(e.key)) {
            const i = items.findIndex((b) => usable(b) && b.textContent.trim().toLowerCase().startsWith(e.key.toLowerCase()));
            if (i >= 0) { if (!isOpen) open(); setActive(i); }
        }
    });

    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') { close(); btn.focus(); } });
    select.addEventListener('change', sync);
    select.form && select.form.addEventListener('reset', () => setTimeout(sync, 0));
    new MutationObserver(build).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
    build();
}

export function initGlassSelects(root = document) {
    root.querySelectorAll('select').forEach(enhance);
}

document.addEventListener('click', (e) => { if (current && !e.target.closest('.gs, .gs-panel')) current.close(); });
window.addEventListener('resize', () => current && current.place());
window.addEventListener('scroll', (e) => { if (current && !(e.target.closest && e.target.closest('.gs-panel'))) current.place(); }, true);
