@extends('layouts.app')

@section('title', $user->exists ? 'Edit '.$copy['noun'] : 'Tambah '.$copy['noun'])

@section('content')
<div class="mx-auto max-w-xl">
    <a href="{{ route($prefix.'.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Kembali</a>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-800">{{ $user->exists ? 'Edit '.$copy['noun'] : 'Tambah '.$copy['noun'] }}</h1>

    <form method="POST" action="{{ $user->exists ? route($prefix.'.update', $user) : route($prefix.'.store') }}" class="glass mt-6 space-y-4 p-6">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <x-field name="name" label="Nama" :value="$user->name" required />
        <x-field name="email" label="Email" type="email" :value="$user->email" required />
        <x-field name="phone" label="No. HP" type="tel" :value="$user->phone" />
        <div>
            <label for="address" class="label">Alamat</label>
            <textarea id="address" name="address" rows="2" maxlength="500" class="input">{{ old('address', $user->address) }}</textarea>
            @error('address')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        @if ($isCourierGroup)
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="vehicle_type" label="Jenis kendaraan" :value="$user->vehicle_type" placeholder="Motor / Mobil" maxlength="30" />
                <x-field name="plate_number" label="Plat nomor" :value="$user->plate_number" placeholder="M 3895 BD" maxlength="15" pattern="[A-Za-z0-9 ]+" data-pattern-message="Plat nomor hanya huruf, angka, dan spasi." />
            </div>
        @elseif (count($roles) > 1)
            <div>
                <label for="role" class="label">Role <span class="text-sky-600">*</span></label>
                <select id="role" name="role" class="input" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                @error('role')<p class="error-text">{{ $message }}</p>@enderror
            </div>
        @endif
        <x-field name="password" label="Password{{ $user->exists ? ' (kosongkan jika tidak diubah)' : '' }}" type="password" :required="! $user->exists" autocomplete="new-password" />
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-sky-500" @checked(old('is_active', $user->is_active))> Akun aktif
        </label>
        <button class="btn-primary">Simpan</button>
    </form>
</div>
@endsection
