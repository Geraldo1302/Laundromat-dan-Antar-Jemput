/**
 * Dialog konfirmasi modern: ganti confirm() bawaan browser.
 * Pakai: <form data-confirm="Pesan..." data-confirm-title="Judul" data-confirm-ok="Ya, hapus" data-confirm-tone="danger">
 */
export function registerDialogs(Alpine) {
    Alpine.store('confirm', {
        open: false,
        title: 'Konfirmasi',
        message: '',
        okText: 'Ya, lanjutkan',
        tone: 'primary',
        form: null,

        ask(form) {
            this.form = form;
            this.title = form.dataset.confirmTitle || (form.dataset.confirmTone === 'danger' ? 'Yakin ingin melanjutkan?' : 'Konfirmasi tindakan');
            this.message = form.dataset.confirm || '';
            this.okText = form.dataset.confirmOk || 'Ya, lanjutkan';
            this.tone = form.dataset.confirmTone || 'primary';
            this.open = true;
            setTimeout(() => document.querySelector('[x-ref="cancelBtn"]')?.focus(), 60);
        },

        cancel() {
            this.open = false;
            this.form = null;
        },

        accept() {
            const form = this.form;
            this.open = false;
            this.form = null;
            if (! form) return;
            form.dataset.confirmed = '1';
            form.requestSubmit();
        },
    });

    // Tangkap submit lebih awal (capture) agar handler lain tidak jalan sebelum konfirmasi.
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (! (form instanceof HTMLFormElement) || ! form.dataset.confirm || form.dataset.confirmed === '1') return;

        e.preventDefault();
        e.stopImmediatePropagation();
        Alpine.store('confirm').ask(form);
    }, true);
}
