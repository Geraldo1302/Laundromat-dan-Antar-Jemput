@extends('layouts.app')

@section('title', $service->exists ? 'Edit Layanan' : 'Tambah Layanan')

@section('content')
<div class="mx-auto max-w-xl">
    <a href="{{ route('admin.services.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Kembali</a>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-800">{{ $service->exists ? 'Edit Layanan' : 'Tambah Layanan' }}</h1>

    <form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="glass mt-6 space-y-4 p-6">
        @csrf
        @if ($service->exists) @method('PUT') @endif

        <x-field name="name" label="Nama layanan" :value="$service->name" required maxlength="100" />
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="unit" class="label">Satuan <span class="text-sky-600">*</span></label>
                <select id="unit" name="unit" class="input" required>
                    @foreach (\App\Enums\ServiceUnit::cases() as $unit)
                        <option value="{{ $unit->value }}" @selected(old('unit', $service->unit?->value) === $unit->value)>{{ $unit->label() }}</option>
                    @endforeach
                </select>
                @error('unit')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <x-field name="price" label="Harga (Rp)" type="number" :value="$service->price" required min="1000" step="500" />
        </div>
        <x-field name="estimated_hours" label="Estimasi pengerjaan (jam)" type="number" :value="$service->estimated_hours" required min="1" max="720" />
        <div>
            <label for="description" class="label">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="1000" class="input">{{ old('description', $service->description) }}</textarea>
            @error('description')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-sky-500" @checked(old('is_active', $service->is_active))> Aktif (tampil & bisa dipesan)
        </label>
        <button class="btn-primary">Simpan</button>
    </form>
</div>
@endsection
