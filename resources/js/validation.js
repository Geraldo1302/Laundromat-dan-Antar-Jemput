/**
 * Validasi sisi-klien untuk SEMUA form di semua role (admin, staff, kurir, customer).
 * Memakai atribut HTML5 (required, minlength, maxlength, min, max, pattern, type) dan menampilkan
 * pesan berbahasa Indonesia. Validasi server (FormRequest) tetap menjadi sumber kebenaran.
 */
function messageFor(el) {
    const v = el.validity;
    const type = (el.type || '').toLowerCase();

    if (v.valueMissing) {
        if (type === 'file') return 'Pilih file terlebih dahulu.';
        if (type === 'radio' || type === 'checkbox') return 'Pilihan ini wajib dipilih.';
        if (el.tagName === 'SELECT') return 'Pilih salah satu opsi.';
        return 'Kolom ini wajib diisi.';
    }
    if (v.typeMismatch) {
        if (type === 'email') return 'Format email tidak valid. Contoh: nama@email.com';
        if (type === 'url') return 'Format tautan tidak valid.';
        return 'Format isian tidak valid.';
    }
    if (v.patternMismatch) return el.dataset.patternMessage || el.title || 'Format isian tidak sesuai.';
    if (v.tooShort) return `Minimal ${el.minLength} karakter (sekarang ${el.value.length}).`;
    if (v.tooLong) return `Maksimal ${el.maxLength} karakter.`;
    if (v.rangeUnderflow) return `Nilai minimal ${el.min}.`;
    if (v.rangeOverflow) return `Nilai maksimal ${el.max}.`;
    if (v.stepMismatch) return 'Nilai tidak sesuai kelipatan yang diizinkan.';
    if (v.badInput) return 'Isian tidak valid.';

    return '';
}

export function registerFormValidation() {
    // Pesan kustom saat browser menandai kolom tidak valid.
    document.addEventListener('invalid', (e) => {
        const el = e.target;
        if (! (el instanceof HTMLElement) || ! ('setCustomValidity' in el)) return;

        el.setCustomValidity('');
        const msg = messageFor(el);
        if (msg) el.setCustomValidity(msg);
        el.setAttribute('aria-invalid', 'true');
    }, true);

    // Bersihkan pesan saat pengguna memperbaiki isian; validasi ulang saat meninggalkan kolom.
    const refresh = (e) => {
        const el = e.target;
        if (! (el instanceof HTMLElement) || ! ('setCustomValidity' in el)) return;
        el.setCustomValidity('');
        if (el.checkValidity()) el.removeAttribute('aria-invalid');
    };
    document.addEventListener('input', refresh, true);
    document.addEventListener('change', refresh, true);

    // Cegah kirim ganda: nonaktifkan tombol submit setelah form valid dikirim.
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (! (form instanceof HTMLFormElement) || e.defaultPrevented) return;

        const buttons = form.querySelectorAll('button[type="submit"], button:not([type])');
        setTimeout(() => buttons.forEach((b) => { b.disabled = true; b.dataset.sending = '1'; }), 0);
    });

    // Tombol "kembali" browser: aktifkan lagi tombol yang tadi dinonaktifkan.
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button[data-sending]').forEach((b) => { b.disabled = false; delete b.dataset.sending; });
    });
}
