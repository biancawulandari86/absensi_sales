import './bootstrap';

import Alpine from 'alpinejs';
import { initSidebarNotch } from './sidebar-notch';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', initSidebarNotch);
