@extends('layouts.app')

@section('title', 'Periksa Pendaftaran Kurir')

@section('content')
@php $u = $profile->user; @endphp
<a href="{{ route('admin.courier-applications.index', ['tab' => $profile->status]) }}" class="text-sm text-slate-500 hover:text-sky-600">← Verifikasi Kurir</a>

<div class="mt-3 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">{{ $u->name }}</h1>
        <p class="text-sm text-slate-500">Mendaftar {{ $profile->created_at->translatedFormat('d M Y, H:i') }}</p>
    </div>
    <span @class(['badge text-sm', 'border-amber-200 bg-amber-50 text-amber-700' => $profile->status === 'pending', 'border-emerald-200 bg-emerald-50 text-emerald-700' => $profile->status === 'approved', 'border-rose-200 bg-rose-50 text-rose-700' => $profile->status === 'rejected'])>{{ $profile->statusLabel() }}</span>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <section class="glass space-y-3 p-6 text-sm lg:col-span-2">
        <h2 class="font-bold text-slate-800">Data pendaftar</h2>
        <dl class="space-y-2">
            @foreach ([
                ['Email', $u->email],
                ['No. HP', $u->phone],
                ['Tanggal lahir', $profile->birth_date->translatedFormat('d M Y').' ('.$profile->birth_date->age.' th)'],
                ['Alamat', $u->address],
                ['NIK', $profile->nik],
                ['Kendaraan', $u->vehicle_type.' · '.$u->plate_number],
                ['No. SIM', $profile->sim_number],
                ['SIM berlaku s/d', $profile->sim_expires_at->translatedFormat('d M Y')],
                ['Kontak darurat', $profile->emergency_name.' ('.$profile->emergency_relation.') · '.$profile->emergency_phone],
                ['Setuju SOP', $profile->sop_agreed_at->translatedFormat('d M Y, H:i')],
            ] as [$label, $value])
                <div class="flex gap-3"><dt class="w-32 shrink-0 text-slate-500">{{ $label }}</dt><dd class="text-slate-800">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if ($u->phone)
            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $u->phone)) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Hubungi via WhatsApp</a>
        @endif
        @if ($profile->sim_expires_at->isPast())<p class="rounded-lg bg-rose-50 p-3 text-xs text-rose-700">SIM sudah kedaluwarsa.</p>@endif
        @if ($profile->status !== 'pending')
            <p class="border-t border-slate-100 pt-3 text-xs text-slate-500">Diperiksa oleh {{ $profile->reviewer?->name ?? '—' }} · {{ $profile->reviewed_at?->translatedFormat('d M Y, H:i') }}
                @if ($profile->rejection_note)<br><strong class="text-rose-600">Alasan ditolak:</strong> {{ $profile->rejection_note }}@endif</p>
        @endif
    </section>

    <div class="space-y-6 lg:col-span-3">
        <section class="glass p-6">
            <h2 class="font-bold text-slate-800">Dokumen</h2>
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

        @if ($profile->status !== 'approved')
            <section class="glass space-y-4 p-6" x-data="{ reject: {{ $errors->has('rejection_note') ? 'true' : 'false' }} }">
                <h2 class="font-bold text-slate-800">Keputusan verifikasi</h2>
                <p class="text-xs text-slate-500">Setujui bila semua dokumen jelas, sesuai identitas, dan SIM masih berlaku. Akun langsung aktif dan kurir bisa login.</p>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.courier-applications.approve', $profile) }}" data-confirm="Setujui dan aktifkan akun kurir ini?" data-confirm-ok="Ya, lanjutkan" data-confirm-tone="primary">@csrf
                        <button class="btn-primary btn-sm">Setujui & Aktifkan</button></form>
                    @if ($profile->status === 'pending')
                        <button type="button" class="btn-danger btn-sm" x-on:click="reject = ! reject">Tolak</button>
                    @endif
                </div>
                <form x-show="reject" x-cloak method="POST" action="{{ route('admin.courier-applications.reject', $profile) }}" class="space-y-2">@csrf
                    <label for="rejection_note" class="label">Alasan penolakan <span class="text-rose-600">*</span></label>
                    <textarea id="rejection_note" name="rejection_note" rows="2" required minlength="5" maxlength="255" class="input" placeholder="Mis. foto KTP buram / SIM kedaluwarsa">{{ old('rejection_note') }}</textarea>
                    @error('rejection_note')<p class="error-text">{{ $message }}</p>@enderror
                    <button class="btn-danger btn-sm">Kirim Penolakan</button>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
