import './bootstrap';

import Alpine from 'alpinejs';
import { initSidebarNotch } from './sidebar-notch';
import { initGlassSelects } from './glass-select';
import { initGlassPickers } from './glass-picker';
import { initMaps } from './route-map';
import { initMobileTables } from './mobile-tables';
import { registerCapture } from './capture-form';
import { initUx } from './ux';
import '../css/ux.css';

window.Alpine = Alpine;
registerCapture(Alpine);

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initSidebarNotch();
    initUx();
    initMobileTables();
    // tab bar mobile: geser supaya menu aktif terlihat di tengah
    const bar = document.getElementById('mobile-tabbar');
    const tab = bar?.querySelector('a.glass-nav-active');
    if (tab) bar.scrollLeft = tab.offsetLeft - (bar.clientWidth - tab.offsetWidth) / 2;
    initGlassSelects();
    initGlassPickers();
    initMaps();
    // select/picker yang muncul belakangan (Alpine x-if / x-for)
    let raf = 0;
    new MutationObserver(() => {
        if (raf) return;
        raf = requestAnimationFrame(() => { raf = 0; initGlassSelects(); initGlassPickers(); initMaps(); initMobileTables(); });
    }).observe(document.body, { childList: true, subtree: true });

    // input angka: tanpa panah naik/turun (CSS) dan scroll mouse tidak mengubah nilai
    document.addEventListener('wheel', (e) => {
        if (document.activeElement && document.activeElement.type === 'number' && document.activeElement === e.target) document.activeElement.blur();
    }, { passive: true });
});

// iOS Safari: :active (efek tekan tombol) baru jalan bila ada listener touchstart di dokumen
document.addEventListener('touchstart', function () {}, { passive: true });
