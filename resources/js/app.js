import './bootstrap';
import './global';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import html2canvas from 'html2canvas';

Alpine.plugin(collapse);

// Exam + Watch pages load vendor /vendor/livekit-client.umd.min.js (2.9.8).
// Do not import livekit-client here: Vite 2.22 overwrote that UMD and Watch
// then joined an empty room against the older production SFU.
window.Alpine = Alpine;
window.html2canvas = html2canvas;

Alpine.start();
