/**
- MODUL VII (frontend) — komponen Alpine "mapPicker" untuk memilih lokasi lewat peta.
- Leaflet & CSS-nya dimuat malas (lazy) hanya di halaman yang memakai peta,
- dan di-bundle oleh Vite sehingga CSP script tetap 'self'.
- Tile: OpenStreetMap. Pencarian alamat: Nominatim wilayah Indonesia + fallback bertingkat.
 */
const EARTH_KM = 6371.0088;
const INDONESIA_CENTER = [-2.5489, 118.0149];
const INDONESIA_BOUNDS = [
    [-11.5, 94.5],
    [6.5, 141.5],
];

/** Jarak garis lurus (haversine), 1 desimal — sama dengan ShippingFeeService di server. */
function distanceKm(a, b) {
    const rad = (d) => (d * Math.PI) / 180;
    const dLat = rad(b.lat - a.lat);
    const dLng = rad(b.lng - a.lng);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;

    return Math.round(EARTH_KM * 2 * Math.asin(Math.min(1, Math.sqrt(h))) * 10) / 10;
}

/** Zona & ongkir menurut jarak — aturan sama dengan ShippingFeeService::forDistance(). */
function quoteFor(km, tariff) {
    const [z1, z2, z3] = tariff.zones.map((z) => z.fee);
    if (km <= 3) return { zone: 'Zona 1 (0-3 km)', fee: z1, extraKm: 0, extraFee: 0 };
    if (km <= 7) return { zone: 'Zona 2 (3-7 km)', fee: z2, extraKm: 0, extraFee: 0 };
    if (km <= 12) return { zone: 'Zona 3 (7-12 km)', fee: z3, extraKm: 0, extraFee: 0 };
    const over = Math.ceil(Math.round((km - 12) * 10) / 10);

    return { zone: `Di atas 12 km (+${over} km)`, fee: z3 + over * tariff.extra_per_km, extraKm: over, extraFee: over * tariff.extra_per_km };
}

/** Susun variasi query dari paling spesifik hingga tingkat desa/kecamatan agar Nominatim tetap menemukan area alamat. */
function buildSearchCandidates(rawQuery) {
    const original = rawQuery.trim();
    const candidates = [original];

    // Bersihkan detail rumah (No, RT/RW, Blok, Gang, Kode Pos, singkatan KAB./KEC./ID)
    const cleaned = original
        .replace(/\b(rt|rw)\.?\s*\d+(\s*\/\s*(rt|rw)?\.?\s*\d+)?/gi, ' ')
        .replace(/\b(no|nomor|blok|kav|gang|gg)\.?\s*[a-z0-9\-\/]+/gi, ' ')
        .replace(/\b\d{5}\b/g, ' ')
        .replace(/\b(kabupaten|kab|kecamatan|kec|kelurahan|kel|desa|ds|provinsi|prov|id|indonesia)\.?\b/gi, ' ')
        .replace(/\s*,\s*/g, ', ')
        .replace(/,\s*,+/g, ',')
        .replace(/\s{2,}/g, ' ')
        .replace(/^,\s*|\s*,$/g, '')
        .trim();

    if (cleaned && cleaned.toLowerCase() !== original.toLowerCase()) {
        candidates.push(cleaned);
    }

    // Jika dipisah koma, buat fallback bertahap (misal: bagian jalan + bagian daerah, lalu hanya bagian daerah)
    const parts = cleaned.split(',').map((p) => p.trim()).filter(Boolean);
    if (parts.length >= 3) {
        // Gabungkan bagian pertama (nama jalan) + 2 bagian wilayah (desa/kecamatan & kabupaten)
        candidates.push(`${parts[0]}, ${parts[1]}, ${parts[2]}`);
        // Hanya wilayah (desa/kelurahan, kecamatan, kabupaten)
        candidates.push(parts.slice(1, 4).join(', '));
    } else if (parts.length === 2) {
        candidates.push(parts[1]);
    }

    return [...new Set(candidates.filter((q) => q.length >= 3))];
}

export function registerMapPicker(Alpine) {
    Alpine.data('mapPicker', (cfg) => {
    let L = null;
    let map = null;
    let marker = null;
    let line = null;
    let pinIcon = null;

    return {
        lat: cfg.lat,
        lng: cfg.lng,
        distance: null,
        zone: '',
        fee: 0,
        extraKm: 0,
        extraFee: 0,
        withinRange: true,
        query: '',
        status: '',

        async init() {
            const [leaflet] = await Promise.all([
                import('leaflet'),
                import('leaflet/dist/leaflet.css'),
            ]);
            L = leaflet.default;

            pinIcon = L.divIcon({
                className: 'wg-pin',
                html: '<svg width="32" height="42" viewBox="0 0 32 42" xmlns="http://www.w3.org/2000/svg"><path d="M16 0C7.2 0 0 7.1 0 15.9 0 27.8 16 42 16 42s16-14.2 16-26.1C32 7.1 24.8 0 16 0z" fill="#0ea5e9" stroke="#0369a1" stroke-width="1.5"/><circle cx="16" cy="16" r="6" fill="#fff"/></svg>',
                iconSize: [32, 42],
                iconAnchor: [16, 42],
            });

            const initialCenter = cfg.hasPoint
                ? [Number(this.lat), Number(this.lng)]
                : (cfg.tariff ? [Number(cfg.tariff.outlet.lat), Number(cfg.tariff.outlet.lng)] : INDONESIA_CENTER);
            const initialZoom = cfg.hasPoint ? 16 : (cfg.tariff ? 13 : 5);

            map = L.map(this.$refs.map, {
                maxBounds: INDONESIA_BOUNDS,
                maxBoundsViscosity: 0.8,
                minZoom: 4,
            }).setView(initialCenter, initialZoom);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap Indonesia',
            }).addTo(map);

            if (cfg.tariff) {
                const o = cfg.tariff.outlet;
                L.circleMarker([o.lat, o.lng], { radius: 9, color: '#0369a1', weight: 3, fillColor: '#38bdf8', fillOpacity: 0.9 })
                    .addTo(map).bindTooltip('Outlet WashGo', { permanent: true, direction: 'top', offset: [0, -8] });
            }

            if (cfg.hasPoint) {
                this.place(this.lat, this.lng);
            } else {
                this.lat = '';
                this.lng = '';
            }

            map.on('click', (e) => this.place(e.latlng.lat, e.latlng.lng, true));
        },

        place(lat, lng, reverse = false) {
            this.lat = Number(lat).toFixed(7);
            this.lng = Number(lng).toFixed(7);

            if (! marker) {
                marker = L.marker([lat, lng], { draggable: true, icon: pinIcon }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    this.place(p.lat, p.lng, true);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }

            this.status = `Titik dipilih: ${this.lat}, ${this.lng}`;
            this.updateQuote(lat, lng);
            if (reverse) this.reverse(lat, lng);
        },

        updateQuote(lat, lng) {
            if (! cfg.tariff) return;
            const o = cfg.tariff.outlet;
            const km = distanceKm(o, { lat: Number(lat), lng: Number(lng) });
            const q = quoteFor(km, cfg.tariff);

            this.distance = km;
            this.zone = q.zone;
            this.fee = q.fee;
            this.extraKm = q.extraKm;
            this.extraFee = q.extraFee;
            this.withinRange = km <= cfg.tariff.max_km;

            if (line) map.removeLayer(line);
            line = L.polyline([[o.lat, o.lng], [Number(lat), Number(lng)]], { color: '#0ea5e9', weight: 3, dashArray: '6 6' }).addTo(map);
        },

        get distanceText() {
            return this.distance === null ? '' : this.distance.toFixed(1).replace('.', ',') + ' km';
        },

        get extraText() {
            const rp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);

            return `Melebihi 12 km: +${this.extraKm} km × ${rp(cfg.tariff.extra_per_km)} = ${rp(this.extraFee)} (tambahan ${rp(cfg.tariff.extra_per_km)} per 1 km)`;
        },

        get feeText() {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(this.fee);
        },

        async queryNominatim(q) {
            const params = new URLSearchParams({
                format: 'json',
                limit: '1',
                countrycodes: 'id',
                'accept-language': 'id',
                q,
            });

            // Prioritaskan hasil di sekitar area outlet (±50 km) tanpa mengunci wilayah lain
            if (cfg.tariff?.outlet) {
                const lat = Number(cfg.tariff.outlet.lat);
                const lng = Number(cfg.tariff.outlet.lng);
                params.set('viewbox', `${lng - 0.5},${lat + 0.5},${lng + 0.5},${lat - 0.5}`);
            }

            const res = await fetch('https://nominatim.openstreetmap.org/search?' + params.toString());
            return await res.json();
        },

        async search() {
            if (this.query.trim().length < 3) { this.status = 'Ketik minimal 3 huruf.'; return; }
            this.status = 'Mencari lokasi di Indonesia…';
            try {
                const candidates = buildSearchCandidates(this.query);
                let found = null;
                let usedFallback = false;

                for (let i = 0; i < candidates.length; i++) {
                    const data = await this.queryNominatim(candidates[i]);
                    if (data && data.length > 0) {
                        found = data[0];
                        usedFallback = i > 0;
                        break;
                    }
                }

                if (! found) {
                    this.status = 'Lokasi tidak ditemukan. Coba ketik nama jalan/desa saja atau klik langsung pada peta.';
                    return;
                }

                const { lat, lon, display_name } = found;
                map.setView([lat, lon], usedFallback ? 16 : 17);
                this.place(parseFloat(lat), parseFloat(lon));
                // Simpan teks lengkap yang diketik pengguna jika menggunakan fallback area
                this.fillAddress(usedFallback ? this.query.trim() : display_name);
                if (usedFallback) {
                    this.status = `Area ditemukan (${this.lat}, ${this.lng}). Geser pin biru jika perlu menyesuaikan titik rumah.`;
                }
            } catch (e) {
                this.status = 'Pencarian gagal. Klik peta secara manual.';
            }
        },

        async reverse(lat, lng) {
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&accept-language=id&lat=${lat}&lon=${lng}`);
                const data = await res.json();
                if (data.display_name) this.fillAddress(data.display_name);
            } catch (e) { /* alamat diisi manual */ }
        },

        fillAddress(text) {
            const el = this.$refs.address;
            if (el && ! el.value.trim()) el.value = text;
        },

        locate() {
            if (! navigator.geolocation) { this.status = 'Browser tidak mendukung geolokasi.'; return; }
            this.status = 'Mengambil lokasi…';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    map.setView([pos.coords.latitude, pos.coords.longitude], 17);
                    this.place(pos.coords.latitude, pos.coords.longitude, true);
                },
                () => { this.status = 'Izin lokasi ditolak. Klik peta secara manual.'; },
            );
        },
    };
    });
}