@extends('layouts.app')

@section('title', 'Detail Kurir')

@section('content')
@php
    $simDays = $profile ? (int) now()->startOfDay()->diffInDays($profile->sim_expires_at, false) : null;
    $statusTone = fn ($s) => match ($s) {
        'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'rejected' => 'border-rose-200 bg-rose-50 text-rose-700',
        default => 'border-amber-200 bg-amber-50 text-amber-700',
    };
    $waNumber = $courier->phone ? preg_replace('/^0/', '62', preg_replace('/\D/', '', $courier->phone)) : null;
    $emergencyWa = $profile ? preg_replace('/^0/', '62', preg_replace('/\D/', '', $profile->emergency_phone)) : null;
@endphp

<a href="{{ route('admin.couriers.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Petugas Kurir</a>

<div class="mt-3 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">{{ $courier->name }}</h1>
        <p class="mt-1 text-sm text-slate-500">
            Terdaftar {{ $courier->created_at->translatedFormat('d M Y') }} ·
            @if ($courier->is_active)<span class="font-semibold text-emerald-600">Akun aktif</span>@else<span class="font-semibold text-rose-600">Akun nonaktif</span>@endif
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if ($profile)
            <span class="badge text-sm {{ $statusTone($profile->status) }}">Verifikasi: {{ $profile->statusLabel() }}</span>
        @else
            <span class="badge border-slate-200 bg-slate-50 text-sm text-slate-600">Data SOP belum dilengkapi</span>
        @endif
        @can('modify', $courier)
            <a href="{{ route('admin.couriers.edit', $courier) }}" class="btn-ghost btn-sm">Edit Akun</a>
        @endcan
    </div>
</div>

<div class="mt-5 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Tugas penjemputan" :value="$courier->pickup_tasks_count" icon="map-pin" tone="sky" />
    <x-stat-card label="Tugas pengantaran" :value="$courier->delivery_tasks_count" icon="truck" tone="emerald" />
    <x-stat-card label="Total tugas" :value="$courier->pickup_tasks_count + $courier->delivery_tasks_count" icon="clipboard-list" tone="amber" />
</div>

@unless ($profile)
    <p class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        Kurir ini belum mengisi data verifikasi SOP (identitas, SIM, kontak darurat, dan dokumen). Minta kurir login lalu melengkapinya di menu <strong>Profil &amp; SOP</strong>.
    </p>
@endunless

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-2">
        <section class="glass space-y-3 p-6 text-sm">
            <h2 class="font-bold text-slate-800">Data akun &amp; kendaraan</h2>
            <dl class="space-y-2">
                @foreach ([
                    ['Nama', $courier->name],
                    ['Email', $courier->email],
                    ['No. HP', $courier->phone ?: '—'],
                    ['Alamat', $courier->address ?: '—'],
                    ['Jenis kendaraan', $courier->vehicle_type ?: '—'],
                    ['Plat nomor', $courier->plate_number ?: '—'],
                ] as [$label, $value])
                    <div class="flex gap-3"><dt class="w-32 shrink-0 text-slate-500">{{ $label }}</dt><dd class="break-words text-slate-800">{{ $value }}</dd></div>
                @endforeach
            </dl>
            @if ($waNumber)
                <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Hubungi via WhatsApp</a>
            @endif
        </section>

        @if ($profile)
            <section class="glass space-y-3 p-6 text-sm">
                <h2 class="font-bold text-slate-800">Identitas &amp; SIM (SOP)</h2>
                <dl class="space-y-2">
                    @foreach ([
                        ['NIK', $profile->nik],
                        ['Tanggal lahir', $profile->birth_date->translatedFormat('d M Y').' ('.$profile->birth_date->age.' th)'],
                        ['No. SIM C', $profile->sim_number],
                        ['SIM berlaku s/d', $profile->sim_expires_at->translatedFormat('d M Y')],
                        ['Setuju SOP', $profile->sop_agreed_at->translatedFormat('d M Y, H:i')],
                    ] as [$label, $value])
                        <div class="flex gap-3"><dt class="w-32 shrink-0 text-slate-500">{{ $label }}</dt><dd class="break-words text-slate-800">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($simDays < 0)
                    <p class="rounded-lg bg-rose-50 p-3 text-xs font-medium text-rose-700">SIM sudah kedaluwarsa.</p>
                @elseif ($simDays <= 30)
                    <p class="rounded-lg bg-amber-50 p-3 text-xs font-medium text-amber-700">SIM akan kedaluwarsa dalam {{ $simDays }} hari.</p>
                @endif
            </section>

            <section class="glass space-y-3 p-6 text-sm">
                <h2 class="font-bold text-slate-800">Kontak darurat</h2>
                <dl class="space-y-2">
                    @foreach ([
                        ['Nama', $profile->emergency_name],
                        ['Hubungan', $profile->emergency_relation],
                        ['No. HP', $profile->emergency_phone],
                    ] as [$label, $value])
                        <div class="flex gap-3"><dt class="w-32 shrink-0 text-slate-500">{{ $label }}</dt><dd class="text-slate-800">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <a href="https://wa.me/{{ $emergencyWa }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Hubungi kontak darurat</a>
            </section>

            <section class="glass space-y-2 p-6 text-sm">
                <h2 class="font-bold text-slate-800">Hasil verifikasi</h2>
                <p><span class="badge {{ $statusTone($profile->status) }}">{{ $profile->statusLabel() }}</span></p>
                @if ($profile->status !== 'pending')
                    <p class="text-xs text-slate-500">Diperiksa oleh {{ $profile->reviewer?->name ?? '—' }} · {{ $profile->reviewed_at?->translatedFormat('d M Y, H:i') }}</p>
                @endif
                @if ($profile->rejection_note)
                    <p class="rounded-lg bg-rose-50 p-3 text-xs text-rose-700"><strong>Alasan ditolak:</strong> {{ $profile->rejection_note }}</p>
                @endif
                <a href="{{ route('admin.courier-applications.show', $profile) }}" class="btn-ghost btn-sm">Buka halaman verifikasi</a>
            </section>
        @endif
    </div>

    <div class="space-y-6 lg:col-span-3">
        @if ($profile)
            <section class="glass p-6">
                <h2 class="font-bold text-slate-800">Dokumen verifikasi</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($documents as $type => [$column, $label])
                        <figure>
                            <a href="{{ route('admin.courier-applications.document', [$profile, $type]) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.courier-applications.document', [$profile, $type]) }}" alt="{{ $label }}" loading="lazy" class="h-40 w-full rounded-xl border border-slate-200 bg-slate-50 object-cover">
                            </a>
                            <figcaption class="mt-1 text-xs text-slate-500">{{ $label }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="glass overflow-x-auto p-6">
            <h2 class="font-bold text-slate-800">Tugas terakhir</h2>
            <table class="table-glass mt-3">
                <thead><tr><th>Kode</th><th>Pelanggan</th><th>Peran</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($tasks as $o)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-semibold text-sky-700 hover:underline">{{ $o->order_code }}</a></td>
                        <td>{{ $o->customer?->name ?? '—' }}</td>
                        <td>
                            @if ($o->pickup_courier_id === $courier->id)<span class="badge border-sky-100 bg-sky-50 text-sky-700">Jemput</span>@endif
                            @if ($o->delivery_courier_id === $courier->id)<span class="badge border-emerald-100 bg-emerald-50 text-emerald-700">Antar</span>@endif
                        </td>
                        <td><x-status-badge :status="$o->status" :type="$o->service_type" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada tugas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    </div>
</div>
@endsection
