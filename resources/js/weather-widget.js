/**
 * MODUL IV/VII — widget cuaca landing page yang menyegarkan diri (tanpa reload halaman).
 * Mengambil /api/v1/weather tiap 60 detik (dan saat tab kembali aktif), jam berjalan tiap detik.
 */
export function registerWeatherWidget(Alpine) {
    Alpine.data('weatherWidget', (initial, tz = 'Asia/Jakarta') => ({
        data: initial,
        now: new Date(),
        lastOk: initial ? new Date() : null,
        failed: false,
        loading: false,
        timers: [],

        init() {
            this.timers.push(setInterval(() => { this.now = new Date(); }, 1000));
            this.timers.push(setInterval(() => this.refresh(), 60_000));
            document.addEventListener('visibilitychange', () => { if (! document.hidden) this.refresh(); });
            if (! initial) this.refresh();
        },

        async refresh() {
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch('/api/v1/weather', { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (! res.ok) throw new Error('bad status');
                this.data = (await res.json()).data;
                this.lastOk = new Date();
                this.failed = false;
            } catch (e) {
                this.failed = true;   // data lama tetap ditampilkan
            } finally {
                this.loading = false;
            }
        },

        get clock() {
            return this.now.toLocaleTimeString('id-ID', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).replace(/\./g, ':');
        },

        get date() {
            return this.now.toLocaleDateString('id-ID', { timeZone: tz, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        get updatedAgo() {
            if (! this.lastOk) return '';
            const s = Math.max(0, Math.round((this.now - this.lastOk) / 1000));
            return s < 5 ? 'baru saja' : (s < 60 ? `${s} detik lalu` : `${Math.floor(s / 60)} menit lalu`);
        },
    }));
}
