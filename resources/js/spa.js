/**
 * MODUL VII — Single Page Application WashGo (halaman /spa)
 * ----------------------------------------------------------
 * Satu halaman Blade sebagai "app shell"; semua data diambil lewat REST API
 * (/api/v1) dengan Bearer token. Navigasi memakai hash (#/orders, #/orders/new, ...)
 * sehingga tidak ada reload halaman. Token disimpan di sessionStorage (hilang saat tab ditutup).
 */

const FLOW = [
    ['pending_pickup', 'Menunggu Penjemputan'],
    ['picking_up', 'Sedang Dijemput'],
    ['weighed', 'Ditimbang'],
    ['washing', 'Sedang Dicuci'],
    ['ironing', 'Sedang Disetrika'],
    ['ready_for_delivery', 'Siap Diantar'],
    ['delivering', 'Sedang Diantar'],
    ['completed', 'Selesai'],
];

const TONES = {
    pending_pickup: 'border-amber-200 bg-amber-50 text-amber-700',
    picking_up: 'border-sky-200 bg-sky-50 text-sky-700',
    weighed: 'border-violet-200 bg-violet-50 text-violet-700',
    washing: 'border-sky-200 bg-sky-50 text-sky-700',
    ironing: 'border-sky-200 bg-sky-50 text-sky-700',
    ready_for_delivery: 'border-indigo-200 bg-indigo-50 text-indigo-700',
    delivering: 'border-indigo-200 bg-indigo-50 text-indigo-700',
    completed: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    cancelled: 'border-rose-200 bg-rose-50 text-rose-700',
};

const TOKEN_KEY = 'washgo_token';

export function registerSpa(Alpine) {
    Alpine.data('washgoSpa', () => ({
        // ---- state ----
        token: sessionStorage.getItem(TOKEN_KEY),
        user: null,
        route: 'login',
        param: null,
        ready: false,
        loading: false,
        flash: '',
        error: '',
        errors: {},
        services: [],
        addresses: [],
        orders: [],
        order: null,
        login: { email: 'customer@washgo.test', password: 'password' },
        register: { name: '', email: '', phone: '', password: '', password_confirmation: '' },
        form: null,
        flow: FLOW,

        // ---- lifecycle ----
        async init() {
            window.addEventListener('hashchange', () => this.navigate());
            if (this.token) {
                try {
                    this.user = (await this.api('/auth/me')).data;
                } catch {
                    this.clearSession();
                }
            }
            this.ready = true;
            this.navigate();
        },

        // ---- HTTP client ----
        async api(path, { method = 'GET', body } = {}) {
            const res = await fetch(`/api/v1${path}`, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(this.token ? { Authorization: `Bearer ${this.token}` } : {}),
                },
                body: body ? JSON.stringify(body) : undefined,
            });
            const data = await res.json().catch(() => ({}));

            if (res.status === 401 && this.token) {
                this.clearSession();
                location.hash = '#/login';
            }
            if (!res.ok) {
                throw { status: res.status, message: data.message || 'Terjadi kesalahan.', errors: data.errors || {} };
            }
            return data;
        },

        // ---- routing ----
        navigate() {
            const hash = location.hash.replace(/^#\/?/, '');
            const [first, second] = hash.split('/');
            this.flash = '';
            this.error = '';
            this.errors = {};

            if (!this.user) {
                this.route = first === 'register' ? 'register' : 'login';
                return;
            }
            if (this.user.role !== 'customer') {
                this.route = 'forbidden';
                return;
            }

            if (first === 'orders' && second === 'new') {
                this.route = 'new';
                this.prepareForm();
            } else if (first === 'orders' && second) {
                this.route = 'detail';
                this.param = decodeURIComponent(second);
                this.loadOrder();
            } else {
                this.route = 'orders';
                this.loadOrders();
            }
        },

        go(hash) {
            location.hash = hash;
        },

        // ---- auth ----
        async doLogin() {
            await this.guard(async () => {
                const data = await this.api('/auth/login', { method: 'POST', body: this.login });
                this.startSession(data);
            });
        },

        async doRegister() {
            await this.guard(async () => {
                const data = await this.api('/auth/register', { method: 'POST', body: this.register });
                this.startSession(data);
            });
        },

        startSession(data) {
            this.token = data.token;
            this.user = data.user;
            sessionStorage.setItem(TOKEN_KEY, data.token);
            this.go('#/orders');
            this.navigate();
        },

        async logout() {
            try { await this.api('/auth/logout', { method: 'POST' }); } catch { /* abaikan */ }
            this.clearSession();
            this.go('#/login');
            this.navigate();
        },

        clearSession() {
            this.token = null;
            this.user = null;
            sessionStorage.removeItem(TOKEN_KEY);
        },

        // ---- data ----
        async loadOrders() {
            await this.guard(async () => {
                this.orders = (await this.api('/orders')).data;
            });
        },

        async loadOrder() {
            this.order = null;
            await this.guard(async () => {
                this.order = (await this.api(`/orders/${this.param}`)).data;
            });
        },

        async cancelOrder() {
            if (!confirm('Batalkan pesanan ini?')) return;
            await this.guard(async () => {
                this.order = (await this.api(`/orders/${this.order.order_code}/cancel`, { method: 'POST' })).data;
                this.flash = 'Pesanan dibatalkan.';
            });
        },

        // ---- form pesanan baru ----
        async prepareForm() {
            this.form = {
                address_id: '',
                pickup_schedule: '',
                notes: '',
                payment_choice: 'cod',
                items: [{ service_id: '', quantity: 1 }],
            };
            await this.guard(async () => {
                [this.services, this.addresses] = (await Promise.all([this.api('/services'), this.api('/addresses')])).map((r) => r.data);
                const def = this.addresses.find((a) => a.is_default) || this.addresses[0];
                if (def) this.form.address_id = String(def.id);
            });
        },

        addItem() { this.form.items.push({ service_id: '', quantity: 1 }); },
        removeItem(i) { if (this.form.items.length > 1) this.form.items.splice(i, 1); },

        serviceOf(id) { return this.services.find((s) => String(s.id) === String(id)); },

        /** Alamat terpilih beserta jarak & ongkir (dihitung server dari titik peta). */
        get selectedAddress() {
            return this.form ? this.addresses.find((a) => String(a.id) === String(this.form.address_id)) : null;
        },

        get estimate() {
            if (!this.form) return 0;
            const zone = this.selectedAddress;
            const items = this.form.items.reduce((sum, row) => {
                const s = this.serviceOf(row.service_id);
                return sum + (s && s.unit === 'pcs' ? s.price * (parseInt(row.quantity) || 0) : 0);
            }, 0);
            return items + (zone ? zone.fee : 0);   // ongkir = fee alamat terpilih
        },

        async submitOrder() {
            await this.guard(async () => {
                // "transfer:bri" -> metode transfer + bank BRI
                const [method, bank] = this.form.payment_choice.split(':');
                const { payment_choice, ...rest } = this.form;
                const payload = {
                    ...rest,
                    payment_method: method,
                    payment_bank: bank || null,
                    pickup_schedule: this.form.pickup_schedule.replace('T', ' '),
                    items: this.form.items.map((r) => ({
                        service_id: r.service_id,
                        quantity: this.serviceOf(r.service_id)?.unit === 'pcs' ? r.quantity : null,
                    })),
                };
                const created = (await this.api('/orders', { method: 'POST', body: payload })).data;
                this.go(`#/orders/${created.order_code}`);
            });
        },

        // ---- util ----
        async guard(fn) {
            this.loading = true;
            this.error = '';
            this.errors = {};
            try {
                await fn();
            } catch (e) {
                this.error = e.message || 'Terjadi kesalahan.';
                this.errors = e.errors || {};
            } finally {
                this.loading = false;
            }
        },

        firstError(field) { return this.errors[field]?.[0] || ''; },

        rupiah(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n || 0); },

        dt(iso) {
            return iso
                ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }).format(new Date(iso))
                : '';
        },

        tone(status) { return TONES[status] || TONES.pending_pickup; },

        /** Langkah stepper + info apakah sudah tercapai & waktunya. */
        steps() {
            if (!this.order) return [];
            const logs = this.order.timeline || [];
            const currentIndex = FLOW.findIndex(([v]) => v === this.order.status.value);
            return FLOW.map(([value, label], i) => {
                const log = logs.find((l) => l.status === value);
                return {
                    value, label,
                    reached: i <= currentIndex,
                    current: i === currentIndex,
                    at: log?.at, description: log?.description,
                };
            });
        },
    }));
}
