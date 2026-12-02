@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
<div class="mx-auto max-w-lg">
    <div class="glass-strong p-8">
        <a href="{{ route('register') }}" class="text-xs text-slate-500 hover:text-sky-600">← Pilih jenis akun</a>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-800">Buat akun pelanggan</h1>
        <p class="mt-1 text-sm text-slate-500">Sudah punya akun? <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Masuk</a></p>

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            <x-field name="name" label="Nama lengkap" required autocomplete="name" />
            <x-field name="email" label="Email" type="email" required autocomplete="username" />
            <x-field name="phone" label="No. HP / WhatsApp" type="tel" required placeholder="081234298880" hint="Format Indonesia, mis. 081234298880" autocomplete="tel" />
            <div>
                <label for="address" class="label">Alamat (opsional)</label>
                <textarea id="address" name="address" rows="2" maxlength="500" class="input" placeholder="Alamat default penjemputan">{{ old('address') }}</textarea>
                @error('address')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="password" label="Password" type="password" required autocomplete="new-password" hint="Min. 8 karakter, huruf & angka" />
                <x-field name="password_confirmation" label="Ulangi password" type="password" required autocomplete="new-password" />
            </div>
            <button class="btn-primary w-full">Daftar</button>
        </form>
    </div>
</div>
@endsection
