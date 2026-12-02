import Alpine from 'alpinejs';
import { registerSpa } from './spa';
import { registerMapPicker } from './map-picker';
import { registerFormValidation } from './validation';
import { registerWeatherWidget } from './weather-widget';
import { registerDialogs } from './dialogs';
import { initMotion } from './motion';
import { initFormState } from './form-state';

window.Alpine = Alpine;

// MODUL VII — komponen SPA (login, pesanan, tracking) memakai REST API /api/v1.
registerSpa(Alpine);

// Pemilih lokasi di peta (alamat pelanggan) — Leaflet dimuat malas.
registerMapPicker(Alpine);

// Tombol cetak tanpa inline-script (kompatibel dengan Content-Security-Policy ketat).
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-print]')) window.print();
});

// Dialog konfirmasi modern (pengganti confirm() bawaan browser).
registerDialogs(Alpine);

// Widget cuaca landing page (menyegarkan diri tiap 60 detik).
registerWeatherWidget(Alpine);

// Validasi form berbahasa Indonesia di semua halaman.
registerFormValidation();

Alpine.start();

// GSAP + ScrollTrigger + Lenis: smooth scroll, judul per kata, animasi masuk & hover kartu.
// Dijalankan setelah Alpine.start() agar panel/komponen Alpine sudah final.
initMotion();

// State management isian form: draf tersimpan otomatis & dipulihkan saat kembali ke halaman form.
initFormState(Alpine);
