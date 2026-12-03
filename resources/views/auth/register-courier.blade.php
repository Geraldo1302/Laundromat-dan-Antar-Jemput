@extends('layouts.guest')

@section('title', 'Daftar Kurir')

@section('content')
<div class="mx-auto max-w-3xl">
    <a href="{{ route('register') }}" class="text-xs text-slate-500 hover:text-sky-600">← Pilih jenis akun</a>
    <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-800">Pendaftaran Kurir WashGo</h1>
    <p class="mt-1 text-sm text-slate-500">Lengkapi data dan dokumen sesuai SOP. Akun aktif setelah diverifikasi admin. Sudah punya akun? <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Masuk</a></p>

    <details class="glass mt-6 p-5 text-sm" open>
        <summary class="cursor-pointer font-bold text-slate-800">SOP Kurir WashGo (baca sebelum mendaftar)</summary>
        <div class="mt-4 grid gap-5 md:grid-cols-3">
            @foreach ([['Syarat pendaftar', $sop['requirements']], ['Prosedur verifikasi', $sop['procedure']], ['Aturan kerja kurir', $sop['rules']]] as [$title, $items])
                <div>
                    <h2 class="font-semibold text-sky-700">{{ $title }}</h2>
                    <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-xs text-slate-600">
                        @foreach ($items as $item)<li>{{ $item }}</li>@endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </details>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" role="alert">
            <p class="font-bold">Pendaftaran belum dapat diproses. Periksa kesalahan berikut:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.courier.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf

        <section class="glass-strong space-y-4 p-6">
            <h2 class="font-bold text-slate-800">1. Data pribadi & akun</h2>
            <x-field name="name" label="Nama lengkap (sesuai KTP)" required autocomplete="name" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="email" label="Email" type="email" required autocomplete="username" />
                <x-field name="phone" label="No. HP / WhatsApp aktif" type="tel" required placeholder="081234298880" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="birth_date" label="Tanggal lahir" type="date" required min="1950-01-02" max="{{ now()->subYears(18)->toDateString() }}" hint="Usia minimal 18 tahun" />
            </div>
            <div>
                <label for="address" class="label">Alamat domisili <span class="text-sky-500">*</span></label>
                <textarea id="address" name="address" rows="2" required minlength="10" maxlength="500" class="input" placeholder="Jalan, RT/RW, desa/kelurahan, kecamatan">{{ old('address') }}</textarea>
                @error('address')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="password" label="Password" type="password" required autocomplete="new-password" hint="Min. 8 karakter, huruf & angka" />
                <x-field name="password_confirmation" label="Ulangi password" type="password" required autocomplete="new-password" />
            </div>
        </section>

        @include('auth._courier-sop-fields')

        <section class="glass-strong space-y-3 p-6">
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="agree_sop" value="1" required class="mt-0.5 size-4 accent-sky-500" @checked(old('agree_sop'))>
                <span>Saya menyatakan data & dokumen di atas benar, telah membaca dan <strong>menyetujui SOP Kurir WashGo</strong>, serta bersedia akun dinonaktifkan bila melanggar.</span>
            </label>
            @error('agree_sop')<p class="error-text">{{ $message }}</p>@enderror
            <button class="btn-primary w-full sm:w-auto">Kirim Pendaftaran Kurir</button>
        </section>
    </form>
</div>
@endsection