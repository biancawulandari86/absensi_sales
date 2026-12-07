/*
 * Notch melengkung sidebar (design.md > Sidebar).
 * Menggambar ulang path clip + border SVG supaya item aktif "menjorok" ke dalam sidebar.
 * Navigasi tetap full page load (link tidak di-preventDefault); notch langsung di posisi item aktif.
 */
export function initSidebarNotch() {
    const sidebar = document.getElementById('main-sidebar');
    const nav = document.getElementById('sidebar-nav');
    const clipPath = document.getElementById('sidebar-clip-path');
    const borderPath = document.getElementById('sidebar-border-path');
    if (!sidebar || !nav || !clipPath || !borderPath) return;

    const buildPath = (w, h, centerY, itemH) => {
        const r = 24, leftX = 14, halfH = itemH / 2, curveR = 20;
        const ny = Math.max(r + halfH + curveR + 2, Math.min(h - r - halfH - curveR - 2, centerY));
        const topY = ny - halfH, botY = ny + halfH;
        return [
            `M ${r},0`, `L ${w - r},0`, `Q ${w},0 ${w},${r}`,
            `L ${w},${topY - curveR}`, `Q ${w},${topY} ${w - curveR},${topY}`,
            `L ${leftX + halfH},${topY}`, `A ${halfH},${halfH} 0 0 0 ${leftX + halfH},${botY}`,
            `L ${w - curveR},${botY}`, `Q ${w},${botY} ${w},${botY + curveR}`,
            `L ${w},${h - r}`, `Q ${w},${h} ${w - r},${h}`,
            `L ${r},${h}`, `Q 0,${h} 0,${h - r}`, `L 0,${r}`, `Q 0,0 ${r},0`, 'Z',
        ].join(' ');
    };

    const render = () => {
        const sRect = sidebar.getBoundingClientRect();
        if (!sRect.width || !sRect.height) return;
        const active = nav.querySelector('a.glass-nav-active');
        if (!active) {
            // tidak ada item aktif (mis. halaman profil): sidebar polos tanpa notch
            const d = `M 24,0 L ${sRect.width - 24},0 Q ${sRect.width},0 ${sRect.width},24 L ${sRect.width},${sRect.height - 24} Q ${sRect.width},${sRect.height} ${sRect.width - 24},${sRect.height} L 24,${sRect.height} Q 0,${sRect.height} 0,${sRect.height - 24} L 0,24 Q 0,0 24,0 Z`;
            clipPath.setAttribute('d', d);
            borderPath.setAttribute('d', d);
            return;
        }
        const aRect = active.getBoundingClientRect();
        const d = buildPath(sRect.width, sRect.height, aRect.top - sRect.top + aRect.height / 2, aRect.height || 40);
        clipPath.setAttribute('d', d);
        borderPath.setAttribute('d', d);
    };

    render();
    window.addEventListener('resize', render);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(render);
    if (typeof ResizeObserver !== 'undefined') new ResizeObserver(render).observe(sidebar);
}
