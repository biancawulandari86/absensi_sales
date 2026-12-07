import './bootstrap';

import Alpine from 'alpinejs';
import { initSidebarNotch } from './sidebar-notch';
import { initGlassSelects } from './glass-select';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initSidebarNotch();
    initGlassSelects();
    // select yang muncul belakangan (Alpine x-if / x-for)
    new MutationObserver(() => initGlassSelects()).observe(document.body, { childList: true, subtree: true });
});
