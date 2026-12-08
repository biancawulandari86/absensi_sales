/*
 * Glass picker (design.md > Date/time picker).
 * Ganti <input type="date|time|month"> native jadi popup glass TANPA ubah view.
 * Input asli tetap ada (tersembunyi) -> name, required, old(), x-model, event input/change, form GET tetap jalan.
 * Nilai: date = YYYY-MM-DD, time = HH:MM, month = YYYY-MM (sama dengan native).
 * Tahun saja: tulis <input type="text" data-year name="year" value="2026"> -> nilai YYYY (kisi 12 tahun, panah geser 12 tahun).
 * Lewati: input dengan atribut data-native, atau di dalam [data-native-selects].
 * Panel pakai position: fixed supaya tidak terpotong kartu overflow-hidden.
 */
const KEEP = /^(w-|mt-|mb-|ml-|mr-|mx-|my-|block$|inline|flex-1|grow|min-w|max-w|col-span|self-)/;
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const DOW = ['Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb', 'Mg'];
const pad = (n) => String(n).padStart(2, '0');
const iso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
const ICON = {
    date: '<path d="M8 2v3M16 2v3M3.5 9h17M5 4.5h14a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 19 20.5H5A1.5 1.5 0 0 1 3.5 19V6A1.5 1.5 0 0 1 5 4.5z"/>',
    year: '<path d="M8 2v3M16 2v3M3.5 9h17M5 4.5h14a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 19 20.5H5A1.5 1.5 0 0 1 3.5 19V6A1.5 1.5 0 0 1 5 4.5z"/>',
    month: '<path d="M8 2v3M16 2v3M3.5 9h17M5 4.5h14a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 19 20.5H5A1.5 1.5 0 0 1 3.5 19V6A1.5 1.5 0 0 1 5 4.5z"/>',
    time: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
};
const CHEV_L = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5l-5 5 5 5"/></svg>';
const CHEV_R = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 5l5 5-5 5"/></svg>';

let openCtl = null;

function fmt(type, v) {
    if (!v) return '';
    if (type === 'time') return v.slice(0, 5);
    if (type === 'year') return String(v).slice(0, 4);
    const [y, m, d] = v.split('-').map(Number);
    if (type === 'month') return `${MONTHS[m - 1].slice(0, 3)} ${y}`;
    return `${pad(d)} ${MONTHS[m - 1].slice(0, 3)} ${y}`;
}

function enhance(input) {
    const type = input.hasAttribute('data-year') ? 'year' : input.type;
    if (!['date', 'time', 'month', 'year'].includes(type)) return;
    if (input.dataset.gpDone || input.hasAttribute('data-native') || input.closest('[data-native-selects]') || input.closest('.swal2-container')) return;
    input.dataset.gpDone = '1';

    const wrap = document.createElement('div');
    wrap.className = 'gp relative ' + [...input.classList].filter((c) => KEEP.test(c)).join(' ');
    if (!/\b(block|inline)/.test(wrap.className)) wrap.classList.add('block');
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    // type=text menjaga nilai tetap string biasa; validasi required tetap jalan
    input.type = 'text';
    input.readOnly = true;
    input.classList.add('gs-native');
    input.tabIndex = -1;
    input.setAttribute('aria-hidden', 'true');

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'glass-input gs-btn';
    btn.setAttribute('aria-haspopup', 'dialog');
    btn.setAttribute('aria-expanded', 'false');
    if (input.id) {
        const lbl = document.querySelector(`label[for="${CSS.escape(input.id)}"]`);
        if (lbl) { lbl.id = lbl.id || input.id + '-label'; btn.setAttribute('aria-labelledby', lbl.id); }
    }
    btn.innerHTML = `<span class="gs-label"></span><svg class="gp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICON[type]}</svg>`;
    wrap.appendChild(btn);
    const label = btn.querySelector('.gs-label');

    const panel = document.createElement('div');
    panel.className = 'gp-panel glass-panel';
    panel.setAttribute('role', 'dialog');
    panel.hidden = true;
    wrap.appendChild(panel);

    const now = new Date();
    let view = { y: now.getFullYear(), m: now.getMonth() }; // untuk date & month

    function sync() {
        const v = input.value;
        label.textContent = v ? fmt(type, v) : (type === 'time' ? 'Pilih jam' : type === 'month' ? 'Pilih bulan' : type === 'year' ? 'Pilih tahun' : 'Pilih tanggal');
        label.classList.toggle('gs-placeholder', !v);
        btn.disabled = input.disabled;
    }

    function commit(v) {
        input.value = v;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        sync();
    }

    function head(title, prev, next) {
        return `<div class="gp-head"><button type="button" class="gp-nav" data-act="${prev}" aria-label="Sebelumnya">${CHEV_L}</button><div class="gp-title">${title}</div><button type="button" class="gp-nav" data-act="${next}" aria-label="Berikutnya">${CHEV_R}</button></div>`;
    }

    function render() {
        const v = input.value;
        if (type === 'date') {
            const first = new Date(view.y, view.m, 1);
            const lead = (first.getDay() + 6) % 7; // Senin = 0
            const days = new Date(view.y, view.m + 1, 0).getDate();
            const today = iso(now.getFullYear(), now.getMonth(), now.getDate());
            let cells = '';
            for (let i = 0; i < lead; i++) cells += '<span></span>';
            for (let d = 1; d <= days; d++) {
                const val = iso(view.y, view.m, d);
                cells += `<button type="button" class="gp-cell${val === v ? ' is-selected' : ''}${val === today ? ' is-today' : ''}" data-date="${val}">${d}</button>`;
            }
            panel.innerHTML = head(`${MONTHS[view.m]} ${view.y}`, 'prev', 'next')
                + `<div class="gp-grid gp-dow">${DOW.map((x) => `<span>${x}</span>`).join('')}</div><div class="gp-grid">${cells}</div>`
                + `<div class="gp-foot"><button type="button" data-act="clear">Hapus</button><button type="button" data-act="today">Hari ini</button></div>`;
        } else if (type === 'year') {
            const cur = v ? String(v).slice(0, 4) : '';
            const thisY = String(now.getFullYear());
            let cells = '';
            for (let y = view.y; y < view.y + 12; y++) {
                cells += `<button type="button" class="gp-cell gp-cell-wide${String(y) === cur ? ' is-selected' : ''}${String(y) === thisY ? ' is-today' : ''}" data-year="${y}">${y}</button>`;
            }
            panel.innerHTML = head(`${view.y} - ${view.y + 11}`, 'prev', 'next')
                + `<div class="gp-grid gp-grid-4">${cells}</div>`
                + `<div class="gp-foot"><span></span><button type="button" data-act="today">Tahun ini</button></div>`;
        } else if (type === 'month') {
            const cur = v ? v.slice(0, 7) : '';
            const todayM = `${now.getFullYear()}-${pad(now.getMonth() + 1)}`;
            let cells = '';
            MONTHS.forEach((name, i) => {
                const val = `${view.y}-${pad(i + 1)}`;
                cells += `<button type="button" class="gp-cell gp-cell-wide${val === cur ? ' is-selected' : ''}${val === todayM ? ' is-today' : ''}" data-month="${val}">${name.slice(0, 3)}</button>`;
            });
            panel.innerHTML = head(String(view.y), 'prev', 'next')
                + `<div class="gp-grid gp-grid-4">${cells}</div>`
                + `<div class="gp-foot"><button type="button" data-act="clear">Hapus</button><button type="button" data-act="today">Bulan ini</button></div>`;
        } else {
            const [hh, mm] = (v || '').split(':');
            const col = (n, sel, key) => Array.from({ length: n }, (_, i) => `<button type="button" class="gp-t${pad(i) === sel ? ' is-selected' : ''}" data-${key}="${pad(i)}">${pad(i)}</button>`).join('');
            panel.innerHTML = `<div class="gp-time"><div class="gp-col" data-col="h">${col(24, hh, 'h')}</div><div class="gp-sep">:</div><div class="gp-col" data-col="m">${col(60, mm, 'm')}</div></div>`
                + `<div class="gp-foot"><button type="button" data-act="clear">Hapus</button><button type="button" data-act="now">Sekarang</button><button type="button" data-act="done" class="gp-done">Selesai</button></div>`;
            panel.querySelectorAll('.gp-col').forEach((c) => {
                const s = c.querySelector('.is-selected');
                if (s) c.scrollTop = s.offsetTop - c.clientHeight / 2 + s.offsetHeight / 2;
            });
        }
    }

    panel.addEventListener('click', (e) => {
        const t = e.target.closest('button');
        if (!t) return;
        e.preventDefault();
        if (t.dataset.date) { commit(t.dataset.date); close(); btn.focus(); return; }
        if (t.dataset.year) { commit(t.dataset.year); close(); btn.focus(); return; }
        if (t.dataset.month) { commit(t.dataset.month); close(); btn.focus(); return; }
        if (t.dataset.h !== undefined || t.dataset.m !== undefined) {
            let [hh, mm] = (input.value || '').split(':');
            if (t.dataset.h !== undefined) hh = t.dataset.h;
            if (t.dataset.m !== undefined) mm = t.dataset.m;
            commit(`${hh || '00'}:${mm || '00'}`);
            const keepH = panel.querySelector('[data-col="h"]').scrollTop;
            const keepM = panel.querySelector('[data-col="m"]').scrollTop;
            render();
            panel.querySelector('[data-col="h"]').scrollTop = keepH;
            panel.querySelector('[data-col="m"]').scrollTop = keepM;
            return;
        }
        switch (t.dataset.act) {
            case 'prev':
                if (type === 'date') { view.m--; if (view.m < 0) { view.m = 11; view.y--; } } else if (type === 'year') view.y -= 12; else view.y--;
                render(); break;
            case 'next':
                if (type === 'date') { view.m++; if (view.m > 11) { view.m = 0; view.y++; } } else if (type === 'year') view.y += 12; else view.y++;
                render(); break;
            case 'clear': commit(''); close(); break;
            case 'today': commit(type === 'year' ? String(now.getFullYear()) : type === 'month' ? `${now.getFullYear()}-${pad(now.getMonth() + 1)}` : iso(now.getFullYear(), now.getMonth(), now.getDate())); close(); break;
            case 'now': commit(`${pad(new Date().getHours())}:${pad(new Date().getMinutes())}`); render(); break;
            case 'done': close(); break;
        }
    });

    function place() {
        const r = btn.getBoundingClientRect();
        const ph = panel.offsetHeight;
        const pw = panel.offsetWidth;
        const up = window.innerHeight - r.bottom < ph + 12 && r.top > ph + 12;
        panel.style.top = (up ? Math.max(8, r.top - ph - 6) : r.bottom + 6) + 'px';
        panel.style.left = Math.min(Math.max(8, r.left), window.innerWidth - pw - 8) + 'px';
    }

    function open() {
        if (input.disabled) return;
        if (openCtl && openCtl !== ctl) openCtl.close();
        const v = input.value;
        if (type === 'year') view = { y: (parseInt(v, 10) || now.getFullYear()) - 4, m: 0 };
        else if (type !== 'time' && v) { const [y, m] = v.split('-').map(Number); view = { y, m: m - 1 }; }
        else if (type !== 'time') view = { y: now.getFullYear(), m: now.getMonth() };
        render();
        // portal ke <body>: lolos dari stacking context kartu (backdrop-filter/transform), fixed jadi relatif ke viewport
        document.body.appendChild(panel);
        panel.hidden = false;
        wrap.classList.add('is-open');
        btn.setAttribute('aria-expanded', 'true');
        place();
        openCtl = ctl;
    }

    function close() {
        panel.hidden = true;
        wrap.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
        if (openCtl === ctl) openCtl = null;
    }

    const ctl = { close, place, wrap, isOpen: () => !panel.hidden };

    btn.addEventListener('click', () => (panel.hidden ? open() : close()));
    btn.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) { e.preventDefault(); close(); } else if (e.key === 'Tab') close(); });
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') { close(); btn.focus(); } });
    input.addEventListener('change', sync);
    input.form && input.form.addEventListener('reset', () => setTimeout(sync, 0));
    sync();
}

export function initGlassPickers(root = document) {
    root.querySelectorAll('input[type="date"], input[type="time"], input[type="month"], input[data-year]').forEach(enhance);
}

document.addEventListener('click', (e) => { if (openCtl && !e.target.closest('.gp, .gp-panel')) openCtl.close(); });
window.addEventListener('resize', () => openCtl && openCtl.place());
window.addEventListener('scroll', (e) => { if (openCtl && !(e.target.closest && e.target.closest('.gp-panel'))) openCtl.place(); }, true);
