@extends('layouts.app')

@section('title', $address->exists ? 'Edit Alamat' : 'Tambah Alamat')

@section('content')
<div class="mx-auto max-w-2xl">
    <a href="{{ route('customer.addresses.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Kembali</a>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-800">{{ $address->exists ? 'Edit Alamat' : 'Tambah Alamat' }}</h1>

    <form method="POST" action="{{ $address->exists ? route('customer.addresses.update', $address->id) : route('customer.addresses.store') }}"
          class="glass mt-6 space-y-4 p-6"
          x-data="mapPicker({ lat: {{ (float) old('latitude', $address->latitude) }}, lng: {{ (float) old('longitude', $address->longitude) }}, hasPoint: {{ old('latitude', $address->exists ? 1 : null) ? 'true' : 'false' }}, tariff: @js($tariff) })">
        @csrf
        @if ($address->exists) @method('PUT') @endif

        <x-field name="label" label="Nama alamat" :value="$address->label" required minlength="2" maxlength="50" placeholder="Rumah / Kantor / Kos" />

        <div>
            <label class="label">Lokasi di peta <span class="text-sky-600">*</span></label>
            <div class="flex flex-wrap gap-2">
                <input type="search" x-model="query" x-on:keydown.enter.prevent="search()" maxlength="100" class="input flex-1" placeholder="Cari tempat / jalan…" aria-label="Cari lokasi">
                <button type="button" class="btn-ghost btn-sm" x-on:click="search()">Cari</button>
                <button type="button" class="btn-ghost btn-sm" x-on:click="locate()">Lokasi saya</button>
            </div>
            <div x-ref="map" class="mt-3 h-72 w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100" role="application" aria-label="Peta pemilihan lokasi"></div>
            <div x-show="distance !== null" x-cloak class="mt-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm" role="status">
                <p class="font-semibold text-slate-800">Jarak ke outlet: <span x-text="distanceText"></span> · <span x-text="zone"></span></p>
                <p class="mt-1 text-slate-600">Ongkos antar-jemput: <strong class="text-sky-700" x-text="feeText"></strong></p>
 <p x-show="extraKm > 0" x-cloak class="mt-1 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800" x-text="extraText"></p>
                <p x-show="! withinRange" class="mt-1 text-xs font-semibold text-rose-600">Di luar jangkauan antar-jemput ({{ $tariff['max_km'] }} km). Anda hanya bisa memilih antar sendiri ke outlet.</p>
            </div>
            <p class="mt-1 text-xs text-slate-500" x-text="status || 'Klik peta atau geser pin untuk menentukan titik lokasi.'"></p>
            <input type="hidden" name="latitude" x-model="lat">
            <input type="hidden" name="longitude" x-model="lng">
            @error('latitude')<p class="error-text">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="address" class="label">Alamat lengkap <span class="text-sky-600">*</span></label>
            <textarea id="address" name="address" rows="3" required minlength="10" maxlength="500" class="input" x-ref="address" placeholder="Nama jalan, nomor, RT/RW, patokan">{{ old('address', $address->address) }}</textarea>
            @error('address')<p class="error-text">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_default" value="1" class="size-4 accent-sky-500" @checked(old('is_default', $address->is_default))> Jadikan alamat utama
        </label>
        <button class="btn-primary">Simpan Alamat</button>
    </form>
</div>
@endsection
