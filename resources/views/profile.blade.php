@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="mx-auto max-w-xl">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Profil Saya</h1>
    <p class="mt-1 text-sm text-slate-500">Role: <span class="font-semibold text-slate-700">{{ $user->role->label() }}</span></p>

    <form method="POST" action="{{ route('profile.update') }}" class="glass mt-6 space-y-4 p-6">
        @csrf @method('PUT')
        <x-field name="name" label="Nama" :value="$user->name" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" required />
        <x-field name="phone" label="No. HP" type="tel" :value="$user->phone" required />
        <div>
            <label for="address" class="label">Alamat</label>
            <textarea id="address" name="address" rows="3" maxlength="500" class="input">{{ old('address', $user->address) }}</textarea>
            @error('address')<p class="error-text">{{ $message }}</p>@enderror
        </div>

        <hr class="border-slate-100">
        <p class="text-sm font-semibold text-slate-800">Ganti password <span class="font-normal text-slate-500">(kosongkan jika tidak diubah)</span></p>
        <x-field name="current_password" label="Password saat ini" type="password" autocomplete="current-password" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="password" label="Password baru" type="password" autocomplete="new-password" />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" />
        </div>
        <button class="btn-primary">Simpan Perubahan</button>
    </form>
</div>
@endsection
