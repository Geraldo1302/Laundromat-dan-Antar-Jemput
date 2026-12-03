@extends('layouts.app')

@section('title', 'Profil & SOP Kurir')

@section('content')
@php
    $user = auth()->user();
    $simDays = $profile ? (int) now()->startOfDay()->diffInDays($profile->sim_expires_at, false) : null;
@endphp

<div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">Profil & SOP Kurir</h1>
    <p class="mt-1 text-sm text-slate-500">Data verifikasi, dokumen kendaraan (KTP, SIM, STNK), dan aturan kerja kurir WashGo.</p>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <section class="glass space-y-4 p-6 text-sm lg:col-span-2">
        <h2 class="font-bold text-slate-800">Status verifikasi & dokumen</h2>
        @if (! $profile)
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-amber-800">Data SOP Anda belum lengkap. Lengkapi formulir di bagian bawah halaman ini agar admin dapat memverifikasi akun Anda.</p>
        @else
            <p>
                <span @class(['badge', 'border-amber-200 bg-amber-50 text-amber-700' => $profile->status === 'pending', 'border-emerald-200 bg-emerald-50 text-emerald-700' => $profile->status === 'approved', 'border-rose-200 bg-rose-50 text-rose-700' => $profile->status === 'rejected'])>{{ $profile->statusLabel() }}</span>
            </p>
            @if ($profile->status === 'rejected' && $profile->rejection_note)
                <p class="rounded-xl bg-rose-50 p-3 text-xs text-rose-700"><strong>Alasan ditolak:</strong> {{ $profile->rejection_note }}. Perbaiki data lalu kirim ulang.</p>
            @endif
            <dl class="space-y-2">
                @foreach ([
                    ['NIK', $profile->maskedNik()],
                    ['Kendaraan', $user->vehicle_type.' · '.$user->plate_number],
                    ['No. SIM C', $profile->sim_number],
                    ['SIM berlaku s/d', $profile->sim_expires_at->translatedFormat('d M Y')],
                    ['Kontak darurat', $profile->emergency_name.' · '.$profile->emergency_phone],
                ] as [$label, $value])
                    <div class="flex gap-3"><dt class="w-32 shrink-0 text-slate-500">{{ $label }}</dt><dd class="text-slate-800">{{ $value }}</dd></div>
                @endforeach
            </dl>

            <div class="border-t border-slate-100 pt-3">
                <p class="mb-2 text-xs font-semibold text-slate-600">Status kelengkapan foto dokumen:</p>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    @foreach (\App\Models\CourierProfile::DOCUMENTS as $type => [$column, $label])
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-white/70 px-2.5 py-2">
                            <span class="font-medium text-slate-700">{{ $label }}</span>
                            @if ($profile->{$column})
                                <span class="font-semibold text-emerald-600">Terunggah ✓</span>
                            @else
                                <span class="font-semibold text-rose-600">Belum ada</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($simDays < 0)
                <p class="rounded-xl bg-rose-50 p-3 text-xs font-medium text-rose-700">SIM Anda sudah kedaluwarsa. Perbarui SIM agar dapat menerima tugas.</p>
            @elseif ($simDays <= 30)
                <p class="rounded-xl bg-amber-50 p-3 text-xs font-medium text-amber-700">SIM Anda akan kedaluwarsa dalam {{ $simDays }} hari. Segera perpanjang dan perbarui data.</p>
            @endif
        @endif
    </section>

    <section class="glass p-6 text-sm lg:col-span-3">
        <h2 class="font-bold text-slate-800">SOP kerja kurir</h2>
        <ol class="mt-3 list-decimal space-y-2 pl-5 text-slate-700">
            @foreach ($sop['rules'] as $rule)<li>{{ $rule }}</li>@endforeach
        </ol>
    </section>
</div>

<form id="form-sop" method="POST" action="{{ route('courier.sop.store') }}" enctype="multipart/form-data" class="mt-6 scroll-mt-24 space-y-6"
      @if ($errors->any()) x-data x-init="$nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))" @endif>
    @csrf
    <div>
        <h2 class="text-lg font-bold text-slate-800">{{ $profile ? 'Perbarui Data & Dokumen Kurir (KTP, Selfie KTP, SIM C, STNK)' : 'Lengkapi data SOP' }}</h2>
        <p class="mt-1 text-sm text-slate-500">Anda dapat memperbarui data kendaraan, masa berlaku SIM, maupun foto KTP, Selfie KTP, SIM C, dan STNK di bawah ini. Setiap pembaruan dokumen akan diverifikasi ulang oleh admin.</p>
    </div>
    @if ($errors->any())
        <p class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert">Ada isian yang belum benar. Periksa kolom yang bertanda merah di bawah ini, lalu pilih ulang foto dokumen sebelum mengirim.</p>
    @endif
    @include('auth._courier-sop-fields', ['vehicle' => $user->vehicle_type, 'plate' => $user->plate_number, 'profile' => $profile, 'withBirthDate' => true, 'start' => 1])
    <section class="glass-strong space-y-3 p-6">
        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="agree_sop" value="1" required class="mt-0.5 size-4 accent-sky-500" @checked(old('agree_sop'))>
            <span>Saya menyatakan data & dokumen (termasuk STNK dan SIM) benar dan <strong>menyetujui SOP Kurir WashGo</strong>.</span>
        </label>
        @error('agree_sop')<p class="error-text">{{ $message }}</p>@enderror
        <button class="btn-primary">{{ $profile ? 'Simpan Perubahan Dokumen & SOP' : 'Kirim Data SOP' }}</button>
    </section>
</form>
@endsection