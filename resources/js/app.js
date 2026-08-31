import './bootstrap';
import './global';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import {
    Room,
    RoomEvent,
    Track,
    createLocalTracks,
    createLocalVideoTrack,
    createLocalAudioTrack,
} from 'livekit-client';
import html2canvas from 'html2canvas';

Alpine.plugin(collapse);

// Expose globals for Blade Alpine components that expect CDN UMD names.
window.Alpine = Alpine;
window.LivekitClient = {
    Room,
    RoomEvent,
    Track,
    createLocalTracks,
    createLocalVideoTrack,
    createLocalAudioTrack,
};
window.html2canvas = html2canvas;

Alpine.start();
