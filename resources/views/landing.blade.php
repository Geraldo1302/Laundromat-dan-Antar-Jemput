@extends('layouts.guest')

@section('title', 'Laundry Antar-Jemput Online')

@section('full')

{{-- =====================================================================
1. HERO
     ===================================================================== --}}
<section class="bg-laundry-pattern relative overflow-hidden">
    <div class="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-sky-200/40 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -left-24 top-40 size-72 rounded-full bg-amber-200/35 blur-3xl" aria-hidden="true"></div>

    <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 pb-28 pt-12 sm:px-6 sm:pt-16 lg:grid-cols-2 lg:gap-8 lg:pb-32 lg:pt-20">

        {{-- Kiri: teks --}}
        <div class="text-center lg:text-left">
            <span class="inline-flex items-center gap-2 rounded-full border border-sky-100 bg-white px-4 py-1.5 text-xs font-semibold text-sky-700 shadow-sm sm:text-sm">
                <x-icon name="sparkles" class="size-4 text-amber-500" />
                Layanan Laundry &amp; Antar-Jemput Cepat
            </span>

            <h1 class="mt-6 text-4xl font-extrabold leading-[1.15] tracking-tight text-slate-800 sm:text-5xl lg:text-[3.4rem]">
                Cucian Numpuk?
                <span class="text-sky-500">Biar Kami Jemput, Cuci &amp; Antar Rapi!</span>
            </h1>

            <p class="mx-auto mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg lg:mx-0">
                Pesan lewat HP, kurir datang ke rumah, cucian ditimbang digital dengan tagihan transparan, lalu dikirim kembali bersih dan wangi. Progresnya bisa Anda pantau kapan saja.
            </p>

            <div class="mt-8 flex flex-col items-stretch gap-3 sm:flex-row sm:justify-center lg:justify-start">
                <a href="{{ route('customer.orders.create') }}" class="btn-primary !px-7 !py-3.5 !text-base">
                    Pesan Antar-Jemput <x-icon name="arrow-right" class="size-4" />
                </a>
                <a href="#layanan" class="btn-ghost !px-7 !py-3.5 !text-base">Lihat Daftar Harga</a>
            </div>

            <ul class="mt-9 flex flex-wrap justify-center gap-x-6 gap-y-3 text-sm font-medium text-slate-600 lg:justify-start">
                <li class="flex items-center gap-2"><span class="grid size-7 place-items-center rounded-full bg-sky-100 text-sky-600"><x-icon name="clock" class="size-4" /></span> Jemput 30 Menit</li>
                <li class="flex items-center gap-2"><span class="grid size-7 place-items-center rounded-full bg-sky-100 text-sky-600"><x-icon name="sparkles" class="size-4" /></span> Higienis &amp; Wangi</li>
                <li class="flex items-center gap-2"><span class="grid size-7 place-items-center rounded-full bg-sky-100 text-sky-600"><x-icon name="map-pin" class="size-4" /></span> Tracking Real-Time</li>
            </ul>
        </div>

        {{-- Kanan: ilustrasi + kartu melayang --}}
        <div class="relative mx-auto w-full max-w-sm sm:max-w-md" aria-hidden="true">
            <div class="absolute -inset-4 rounded-[2.5rem] bg-gradient-to-br from-sky-200/70 to-sky-100/30"></div>

            <div class="relative rounded-[2rem] border border-sky-100 bg-white p-6 shadow-xl shadow-sky-200/50 sm:p-8">
                <svg viewBox="0 0 320 360" class="mx-auto h-auto w-full max-w-[17rem]" role="img">
                    <defs>
                        <linearGradient id="wg-water" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#bae6fd"/><stop offset="1" stop-color="#0ea5e9"/>
                        </linearGradient>
                        <clipPath id="wg-drum"><circle cx="160" cy="215" r="58"/></clipPath>
                    </defs>
                    <rect x="40" y="20" width="240" height="320" rx="36" fill="#fff" stroke="#e0f2fe" stroke-width="4"/>
                    <path d="M40 56a36 36 0 0 1 36-36h168a36 36 0 0 1 36 36v34H40z" fill="#f0f9ff"/>
                    <circle cx="78" cy="55" r="12" fill="#0ea5e9"/>
                    <circle cx="112" cy="55" r="8" fill="#bae6fd"/>
                    <rect x="188" y="43" width="72" height="24" rx="12" fill="#e0f2fe"/>
                    <circle cx="204" cy="55" r="5" fill="#fbbf24"/>
                    <circle cx="160" cy="215" r="86" fill="#e0f2fe"/>
                    <circle cx="160" cy="215" r="72" fill="#fff"/>
                    <circle cx="160" cy="215" r="58" fill="#e0f2fe"/>
                    <g clip-path="url(#wg-drum)">
                        <path d="M90 205c14-10 28 10 42 0s28 10 42 0 28 10 44 0V290H90z" fill="url(#wg-water)"/>
                        <g fill="#fff" opacity=".85">
                            <circle cx="136" cy="236" r="7"/><circle cx="178" cy="250" r="5"/>
                            <circle cx="158" cy="224" r="4"/><circle cx="190" cy="228" r="3"/>
                        </g>
                    </g>
                    <path d="M118 188a58 58 0 0 1 30-22" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" opacity=".9"/>
                    <rect x="120" y="312" width="80" height="8" rx="4" fill="#e0f2fe"/>
                </svg>
            </div>

            {{-- Kartu melayang: estimasi --}}
            <div class="absolute -left-3 top-8 flex animate-float items-center gap-3 rounded-2xl border border-sky-100 bg-white p-3 pr-5 shadow-lg shadow-sky-200/50 motion-reduce:animate-none sm:-left-10">
                <span class="grid size-10 place-items-center rounded-full bg-amber-100 text-amber-600"><x-icon name="clock" class="size-5" /></span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500">Estimasi pengerjaan</p>
                    <p class="text-sm font-extrabold text-slate-800">24 – 48 Jam</p>
                </div>
            </div>

            {{-- Kartu melayang: status --}}
            <div class="absolute -right-3 bottom-10 w-44 animate-float-slow rounded-2xl border border-sky-100 bg-white p-3.5 shadow-lg shadow-sky-200/50 motion-reduce:animate-none sm:-right-8 sm:w-48">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-800">
                    <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-sky-400 opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex size-2.5 rounded-full bg-sky-500"></span></span>
                    Sedang Dicuci
                </div>
                <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-sky-100"><div class="h-full w-[55%] rounded-full bg-sky-500"></div></div>
                <p class="mt-2 text-[11px] text-slate-500">Pantau tiap tahap secara live</p>
            </div>

            {{-- Label highlight --}}
            <span class="absolute -top-3 right-6 inline-flex items-center gap-1.5 rounded-full bg-amber-400 px-3.5 py-1.5 text-xs font-bold text-slate-900 shadow-md shadow-amber-200">
                <x-icon name="zap" class="size-3.5" /> Express 24 Jam
            </span>
        </div>
    </div>
</section>

{{-- =====================================================================
2. QUICK TRACK + CUACA (mengambang di bawah hero)
     ===================================================================== --}}
<section id="cek-status" class="relative z-10 mx-auto -mt-14 max-w-5xl scroll-mt-28 px-4 sm:px-6 lg:-mt-16">
    <div class="grid gap-5 rounded-3xl border border-sky-100 bg-white p-5 shadow-xl shadow-sky-100/60 sm:p-7 lg:grid-cols-[1.4fr_1fr] lg:gap-8">
        <div>
            <h2 class="flex items-center gap-2 text-lg font-bold text-slate-800">
                <x-icon name="search" class="size-5 text-sky-500" /> Cek Status Cucian
            </h2>
            <p class="mt-1 text-sm text-slate-500">Masukkan kode pesanan Anda, tanpa perlu login.</p>
            <form method="GET" action="{{ route('track') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                <label for="code" class="sr-only">Kode pesanan</label>
                <input id="code" name="code" required minlength="10" maxlength="30" pattern="[Ww][Ss][Hh]-[0-9]{8}-[0-9]{3,}" data-pattern-message="Format kode: WSH-TAHUNBULANTANGGAL-001" autocomplete="off"
                       placeholder="{{ 'WSH-'.now()->format('Ymd').'-001' }}"
                       class="input !rounded-full !px-5 !py-3 font-mono uppercase tracking-wide">
                <button class="btn-primary shrink-0 !py-3">Lacak Cucian</button>
            </form>
        </div>

        {{-- MODUL IV: widget dari API eksternal Open-Meteo — menyegarkan diri tiap 60 detik --}}
        <div class="rounded-2xl bg-sky-50 p-4 sm:p-5" x-data="weatherWidget(@js($weather), @js(config('services.weather.timezone')))" aria-live="polite">
            <template x-if="data">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Cuaca Jemur · <span x-text="data.city"></span></p>
                            <p class="mt-1 text-3xl font-extrabold text-slate-800"><span x-text="Math.round(data.temperature)"></span>°C
                                <span class="text-sm font-semibold text-slate-600" x-text="data.label"></span></p>
                        </div>
                        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-amber-500 shadow-sm">
                            <span x-show="data.icon === 'sun'"><x-icon name="sun" class="size-6" /></span>
                            <span x-show="data.icon === 'moon'" x-cloak><x-icon name="moon" class="size-6 text-indigo-400" /></span>
                            <span x-show="data.icon === 'cloud'" x-cloak><x-icon name="cloud" class="size-6 text-slate-500" /></span>
                            <span x-show="data.icon === 'cloud-rain'" x-cloak><x-icon name="cloud-rain" class="size-6 text-sky-500" /></span>
                            <span x-show="data.icon === 'cloud-lightning'" x-cloak><x-icon name="cloud-lightning" class="size-6 text-violet-500" /></span>
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Lembap <span x-text="data.humidity"></span>% · Angin <span x-text="Math.round(data.wind)"></span> km/j · Hujan <span x-text="data.precipitation"></span> mm</p>
                    <p class="mt-3 rounded-xl px-3 py-2 text-xs font-medium" :class="data.good_for_drying ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'" x-text="data.tip"></p>
                    <p class="mt-3 flex flex-wrap items-center justify-between gap-x-3 text-[11px] text-slate-500">
                        <span><span class="font-mono font-semibold text-slate-700" x-text="clock"></span> WIB · <span x-text="date"></span></span>
                        <span :class="failed ? 'text-amber-600' : 'text-emerald-600'">
                            <span class="mr-1 inline-block size-1.5 rounded-full bg-current" :class="loading ? 'animate-pulse' : ''"></span>
                            <span x-text="failed ? 'Gagal memperbarui, data lama · ' + updatedAgo : 'Diperbarui ' + updatedAgo"></span>
                        </span>
                    </p>
                </div>
            </template>
            <template x-if="! data">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white text-slate-400 shadow-sm"><x-icon name="sun" class="size-5" /></span>
                    <p class="text-sm leading-relaxed text-slate-600">Info cuaca sedang tidak tersedia. Mencoba lagi otomatis… Cucian Anda tetap kami keringkan dengan mesin pengering.</p>
                </div>
            </template>
        </div>
    </div>
</section>

{{-- =====================================================================
3. KATALOG LAYANAN & DAFTAR HARGA (dinamis dari $services)
     ===================================================================== --}}
<section id="layanan" class="bg-laundry-pattern scroll-mt-20 border-y border-sky-100/80 py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center">
            <span class="inline-block rounded-full bg-sky-100 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-sky-700">Layanan &amp; Harga</span>
            <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">Pilih paket yang pas untuk cucian Anda</h2>
            <p class="mt-3 text-slate-600">Harga selalu mengikuti data terbaru dari outlet. Tagihan final dihitung dari berat yang ditimbang.</p>
        </div>

        <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($services as $service)
                @php
                    $isKg = $service->unit->value === 'kg';
                    $isExpress = $service->estimated_hours <= 24;
                    $slug = \Illuminate\Support\Str::lower($service->name);
                    $imageUrl = match (true) {
                        \Illuminate\Support\Str::contains($slug, 'setrika') => asset('images/services/setrika.jpg'),
                        \Illuminate\Support\Str::contains($slug, 'kering') => asset('images/services/cuci-kering.jpg'),
                        \Illuminate\Support\Str::contains($slug, 'komplit') => asset('images/services/cuci-komplit.jpg'),
                        \Illuminate\Support\Str::contains($slug, 'express') => asset('images/services/express.jpg'),
                        \Illuminate\Support\Str::contains($slug, 'selimut') => asset('images/services/selimut.jpg'),
                        \Illuminate\Support\Str::contains($slug, 'bedcover') => asset('images/services/bedcover.jpg'),
                        default => asset('images/services/default-laundry.jpg'),
                    };
                @endphp
                <article data-enter @class([
                    'group relative flex flex-col overflow-hidden rounded-3xl border bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-sky-100/70',
                    'border-amber-200' => $isExpress,
                    'border-slate-100 hover:border-sky-200' => ! $isExpress,
                ])>
                    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-slate-50">
                        <img src="{{ $imageUrl }}"
                             alt="{{ $service->name }}"
                             class="h-40 w-full object-cover">
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-1.5">
                        @if ($isExpress)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-700"><x-icon name="zap" class="size-3" /> Express</span>
                        @endif
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-sky-100 text-sky-700' => $isKg, 'bg-slate-100 text-slate-600' => ! $isKg])>{{ $isKg ? 'Kiloan' : 'Satuan' }}</span>
                    </div>

                    <h3 class="mt-4 text-lg font-bold text-slate-800">{{ $service->name }}</h3>

                    <p class="mt-2 flex items-end gap-1">
                        <span class="text-3xl font-extrabold tracking-tight text-slate-800">@rupiah($service->price)</span>
                        <span class="pb-1 text-sm font-medium text-slate-500">/{{ $service->unit->value }}</span>
                    </p>

                    <p class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-sky-600">
                        <x-icon name="clock" class="size-4" /> {{ $service->estimated_hours }} Jam
                    </p>

                    <p class="mt-3 flex-1 text-sm leading-relaxed text-slate-600">{{ $service->description }}</p>

                    <a href="{{ route('customer.orders.create') }}"
                       class="mt-6 inline-flex items-center justify-center rounded-full border border-sky-200 px-5 py-2.5 text-sm font-semibold text-sky-600 transition group-hover:border-sky-500 group-hover:bg-sky-500 group-hover:text-white">
                        Pilih Layanan
                    </a>
                </article>
            @empty
                <div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-slate-50 p-10 text-center text-slate-500">
                    Belum ada layanan aktif saat ini.
                </div>
            @endforelse
        </div>

        {{-- Tarif antar-jemput (berdasarkan jarak dari outlet) --}}
        <div class="mt-10 rounded-3xl border border-sky-100 bg-sky-50/60 p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-full bg-white text-sky-600 shadow-sm"><x-icon name="truck" class="size-5" /></span>
                <div>
                    <h3 class="font-bold text-slate-800">Tarif Antar-Jemput</h3>
                    <p class="text-sm text-slate-500">Ongkir dihitung otomatis dari jarak alamat Anda (titik peta) ke outlet.</p>
                </div>
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($tariff['zones'] as $zone)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-white bg-white p-4 shadow-sm">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $zone['label'] }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $zone['range'] }}</p>
                        </div>
                        <p class="shrink-0 text-base font-extrabold text-sky-600">@rupiah($zone['fee'])</p>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-white bg-white p-4 shadow-sm">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">Di atas 12 km</p>
                        <p class="truncate text-xs text-slate-500">Zona 3 + per km berikutnya</p>
                    </div>
                    <p class="shrink-0 text-base font-extrabold text-sky-600">+@rupiah($tariff['extra_per_km'])<span class="text-xs font-semibold text-slate-500">/km</span></p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
4. CARA KERJA — 4 LANGKAH
     ===================================================================== --}}
<section id="cara-kerja" class="scroll-mt-20 bg-sky-50/70 py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center">
            <span class="inline-block rounded-full bg-white px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-sky-700 shadow-sm">Cara Kerja</span>
            <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">4 langkah mudah, cucian beres</h2>
            <p class="mt-3 text-slate-600">Tidak perlu antre dan tidak perlu nota kertas. Semuanya tercatat rapi di akun Anda.</p>
        </div>

        <ol class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['smartphone', 'Pesan Online', 'Pilih layanan, isi alamat dan jadwal jemput, lalu tentukan metode pembayaran.'],
                ['truck', 'Kurir Jemput', 'Petugas datang ke alamat Anda, menjemput cucian, dan menimbangnya secara digital.'],
                ['washing-machine', 'Dicuci & Setrika', 'Cucian dicuci, dikeringkan, dan disetrika. Anda bisa memantau tiap tahap.'],
                ['home', 'Diantar Bersih', 'Cucian bersih dan wangi diantar kembali ke pintu rumah Anda.'],
            ] as $i => [$icon, $title, $desc])
                <li class="relative rounded-3xl border border-white bg-white p-6 shadow-sm">
                    <div class="flex items-center gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-sky-500 text-lg font-extrabold text-white shadow-md shadow-sky-200">{{ $i + 1 }}</span>
                        <span class="grid size-11 place-items-center rounded-2xl bg-sky-100 text-sky-600"><x-icon :name="$icon" class="size-6" /></span>
                    </div>
                    <h3 class="mt-5 text-lg font-bold text-slate-800">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $desc }}</p>

                    @unless ($loop->last)
                        <span class="absolute -right-5 top-1/2 z-10 hidden size-8 -translate-y-1/2 place-items-center rounded-full border border-sky-100 bg-white text-sky-500 shadow-sm lg:grid" aria-hidden="true">
                            <x-icon name="arrow-right" class="size-4" />
                        </span>
                    @endunless
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- =====================================================================
4b. ULASAN PELANGGAN (dari rating & ulasan customer setelah pesanan selesai)
     ===================================================================== --}}
<section id="ulasan" class="mx-auto max-w-7xl scroll-mt-20 px-4 pt-20 sm:px-6">
    <div class="mx-auto max-w-2xl text-center">
        <span class="inline-block rounded-full bg-amber-100 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-amber-700">Ulasan Pelanggan</span>
        <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-800 sm:text-4xl">Kata mereka tentang WashGo</h2>
        @if ($reviewStats['count'] > 0)
            <p class="mt-3 flex items-center justify-center gap-2 text-slate-600">
                <span class="text-2xl font-extrabold text-slate-800">{{ number_format($reviewStats['avg'], 1, ',', '.') }}</span>
                <span class="text-xl text-amber-400" aria-hidden="true">{{ str_repeat('★', (int) round($reviewStats['avg'])) }}<span class="text-slate-300">{{ str_repeat('★', 5 - (int) round($reviewStats['avg'])) }}</span></span>
                <span class="text-sm">dari {{ $reviewStats['count'] }} ulasan</span>
            </p>
        @endif
    </div>

    @if ($reviews->isEmpty())
        <p class="mx-auto mt-8 max-w-md rounded-2xl border border-slate-100 bg-white p-6 text-center text-sm text-slate-500">Belum ada ulasan. Jadilah yang pertama memberi ulasan setelah pesanan Anda selesai.</p>
    @else
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($reviews as $review)
                <figure class="flex flex-col rounded-3xl border border-slate-100 bg-white p-6 shadow-sm">
                    <p class="text-lg text-amber-400" aria-label="Rating {{ $review->rating }} dari 5">{{ str_repeat('★', $review->rating) }}<span class="text-slate-200">{{ str_repeat('★', 5 - $review->rating) }}</span></p>
                    <blockquote class="mt-3 flex-1 text-sm leading-relaxed text-slate-700">
                        @if ($review->comment)“{{ $review->comment }}”@else<span class="text-slate-400">Pelanggan tidak menulis komentar.</span>@endif
                    </blockquote>
                    <figcaption class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-4">
                        <span class="grid size-9 place-items-center rounded-full bg-sky-100 text-sm font-bold text-sky-700">{{ mb_strtoupper(mb_substr($review->customer->name, 0, 1)) }}</span>
                        <span class="text-sm">
                            <span class="block font-semibold text-slate-800">{{ \App\Models\Review::maskName($review->customer->name) }}</span>
                            <span class="block text-xs text-slate-500">{{ $review->created_at->translatedFormat('d M Y') }}</span>
                        </span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</section>

{{-- =====================================================================
5. CTA PENUTUP
     ===================================================================== --}}
<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6">
    <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-sky-500 to-sky-600 px-6 py-12 text-center shadow-xl shadow-sky-200/60 sm:px-12 sm:py-16">
        <div class="pointer-events-none absolute -right-16 -top-16 size-64 rounded-full bg-white/10" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-20 -left-10 size-56 rounded-full bg-white/10" aria-hidden="true"></div>

        <div class="relative">
            <h2 class="mx-auto max-w-2xl text-3xl font-extrabold tracking-tight !text-white sm:text-4xl">Siap cucian bersih tanpa repot?</h2>
            <p class="mx-auto mt-3 max-w-xl text-sky-50">Daftar gratis dan jadwalkan penjemputan pertama Anda dalam kurang dari 2 menit.</p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('customer.orders.create') }}" class="btn-accent !px-8 !py-3.5 !text-base">Pesan Sekarang <x-icon name="arrow-right" class="size-4" /></a>
                @guest
                    <a href="{{ route('register') }}" class="btn !border !border-white/60 !px-8 !py-3.5 !text-base text-white hover:!bg-white/10">Buat Akun Gratis</a>
                @endguest
            </div>
        </div>
    </div>
</section>
@endsection