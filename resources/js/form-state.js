/**
 * State management isian form — draf tersimpan otomatis
 * ----------------------------------------------------------------
 * Saat pengguna sedang mengisi form lalu berpindah halaman (tombol kembali, klik menu, dsb.),
 * isian yang belum dikirim dipulihkan ketika form dibuka lagi.
 *
 *  - Disimpan di sessionStorage (per-tab, hilang saat tab ditutup) dan terikat ke ID pengguna.
 *  - Disimpan lewat Alpine store `drafts` agar bisa dipakai komponen lain: $store.drafts.clearAll(), dst.
 *  - TIDAK menyimpan: password, berkas/foto (batasan keamanan browser), field tersembunyi, token CSRF.
 *  - Draf dibuang saat form berhasil dikirim, saat logout, atau setelah 12 jam.
 *  - Form dapat dikecualikan dengan atribut data-no-persist (pada <form>) atau pada field tertentu.
 */
const PREFIX = 'wg:draft:';
const MAX_AGE = 12 * 60 * 60 * 1000;
const SKIP_PATHS = ['/login', '/logout'];
const SKIP_TYPES = ['password', 'file', 'hidden', 'submit', 'button', 'reset', 'image'];

let uid = 'guest';

const storage = {
    get(key) {
        try { return window.sessionStorage.getItem(key); } catch { return null; }
    },
    set(key, value) {
        try { window.sessionStorage.setItem(key, value); } catch { /* penyimpanan penuh / diblokir: abaikan */ }
    },
    remove(key) {
        try { window.sessionStorage.removeItem(key); } catch { /* abaikan */ }
    },
    keys() {
        try { return Object.keys(window.sessionStorage); } catch { return []; }
    },
};

const formKey = (form) => {
    let path;
    try { path = new URL(form.getAttribute('action') || window.location.href, window.location.href).pathname; }
    catch { path = window.location.pathname; }
    const method = (form.querySelector('input[name="_method"]')?.value || form.method || 'post').toLowerCase();
    return `${PREFIX}${uid}:${method}:${path}`;
};

const isPersistable = (el) => {
    if (!el.name || el.name.startsWith('_') || el.disabled || el.readOnly) return false;
    if (el.hasAttribute('data-no-persist') || el.closest('[data-no-persist]')) return false;
    if (el.tagName === 'INPUT') return !SKIP_TYPES.includes(el.type);
    return el.tagName === 'TEXTAREA' || el.tagName === 'SELECT';
};

/** Daftar field form dengan kunci unik (nama + urutan untuk nama yang berulang, mis. radio / name[]). */
const fieldsOf = (form) => {
    const seen = {};
    return [...form.elements].filter(isPersistable).map((el) => {
        seen[el.name] = (seen[el.name] ?? -1) + 1;
        return { id: `${el.name}#${seen[el.name]}`, el };
    });
};

const valueOf = (el) => (el.type === 'checkbox' || el.type === 'radio' ? el.checked : el.value);

const hasErrors = (form) => !!form.querySelector('[aria-invalid="true"], .error-text');

const trackable = (form) => {
    if (form.hasAttribute('data-no-persist') || form.closest('[data-no-persist]')) return false;
    if ((form.method || 'get').toLowerCase() === 'get') return false;
    try {
        const path = new URL(form.getAttribute('action') || window.location.href, window.location.href).pathname;
        if (SKIP_PATHS.some((p) => path.endsWith(p))) return false;
    } catch { return false; }
    return fieldsOf(form).length > 0;
};

function save(form) {
    const values = {};
    fieldsOf(form).forEach(({ id, el }) => { values[id] = valueOf(el); });
    storage.set(formKey(form), JSON.stringify({ t: Date.now(), v: values }));
}

function restore(form) {
    const raw = storage.get(formKey(form));
    if (!raw) return 0;

    let draft;
    try { draft = JSON.parse(raw); } catch { storage.remove(formKey(form)); return 0; }
    if (!draft?.v || Date.now() - draft.t > MAX_AGE) { storage.remove(formKey(form)); return 0; }

    let restored = 0;
    fieldsOf(form).forEach(({ id, el }) => {
        if (!(id in draft.v)) return;
        const saved = draft.v[id];
        if (valueOf(el) === saved) return;
        if (el.type === 'checkbox' || el.type === 'radio') {
            el.checked = !!saved;
        } else {
            if (el.tagName === 'SELECT' && ![...el.options].some((o) => o.value === saved)) return;
            el.value = saved;
        }
        // Beri tahu Alpine (x-model) dan validasi sisi-klien bahwa nilainya berubah.
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
        restored++;
    });
    return restored;
}

function showBanner(form, store) {
    const hasFile = !!form.querySelector('input[type="file"]');
    const banner = document.createElement('div');
    banner.setAttribute('role', 'status');
    banner.className = 'mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-sm text-sky-800';
    const text = document.createElement('span');
    text.textContent = 'Isian yang belum dikirim dipulihkan otomatis.' + (hasFile ? ' Foto/berkas perlu dipilih ulang.' : '');
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'font-semibold underline underline-offset-2 hover:text-sky-600';
    btn.textContent = 'Hapus draf';
    btn.addEventListener('click', () => {
        store.clear(form);
        window.location.reload();
    });
    banner.append(text, btn);
    form.before(banner);
}

export function initFormState(Alpine) {
    uid = document.body.dataset.user || 'guest';

    const store = Alpine.store('drafts', {
        save, restore,
        clear(form) {
            storage.remove(formKey(form));
            storage.remove(`${formKey(form)}:sub`);
        },
        clearAll() {
            storage.keys().filter((k) => k.startsWith(PREFIX)).forEach((k) => storage.remove(k));
        },
    });

    const forms = [...document.forms].filter(trackable);

    // 1) Bereskan hasil pengiriman sebelumnya: berhasil -> hapus draf; gagal validasi -> pertahankan.
    storage.keys().filter((k) => k.startsWith(`${PREFIX}${uid}:`) && k.endsWith(':sub')).forEach((subKey) => {
        const key = subKey.slice(0, -4);
        storage.remove(subKey);
        const form = forms.find((f) => formKey(f) === key);
        if (form && hasErrors(form)) {
            save(form);   // isian dari old() server dijadikan draf lagi
        } else {
            storage.remove(key);
        }
    });

    // 2) Pulihkan draf (kecuali halaman sedang menampilkan galat validasi, isiannya sudah dari server).
    forms.forEach((form) => {
        if (hasErrors(form)) return;
        if (restore(form) > 0) showBanner(form, store);
    });

    // 3) Simpan saat mengetik / mengubah isian.
    const timers = new Map();
    const queue = (e, delay) => {
        const form = e.target.form || e.target.closest?.('form');
        if (!form || !isPersistable(e.target) || !trackable(form)) return;
        clearTimeout(timers.get(form));
        timers.set(form, setTimeout(() => save(form), delay));
    };
    document.addEventListener('input', (e) => queue(e, 300), true);
    document.addEventListener('change', (e) => queue(e, 0), true);

    // Pastikan penyimpanan terakhir tidak hilang saat berpindah halaman.
    window.addEventListener('pagehide', () => {
        timers.forEach((t, form) => { clearTimeout(t); if (form.isConnected) save(form); });
    });

    // 4) Saat dikirim: tandai (hasilnya dinilai di halaman berikutnya). Logout: hapus semua draf.
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        // Dibatalkan oleh validasi klien / dialog konfirmasi: form belum benar-benar dikirim.
        if (e.defaultPrevented) return;
        if ((form.getAttribute('action') || '').endsWith('/logout')) { store.clearAll(); return; }
        if (!trackable(form)) return;
        save(form);
        storage.set(`${formKey(form)}:sub`, '1');
    });
}
