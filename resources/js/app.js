import './bootstrap';

import Alpine from 'alpinejs';
import { initSidebarNotch } from './sidebar-notch';
import { initGlassSelects } from './glass-select';
import { initGlassPickers } from './glass-picker';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initSidebarNotch();
    initGlassSelects();
    initGlassPickers();
    // select/picker yang muncul belakangan (Alpine x-if / x-for)
    new MutationObserver(() => { initGlassSelects(); initGlassPickers(); }).observe(document.body, { childList: true, subtree: true });

    // input angka: tanpa panah naik/turun (CSS) dan scroll mouse tidak mengubah nilai
    document.addEventListener('wheel', (e) => {
        if (document.activeElement && document.activeElement.type === 'number' && document.activeElement === e.target) document.activeElement.blur();
    }, { passive: true });
});
