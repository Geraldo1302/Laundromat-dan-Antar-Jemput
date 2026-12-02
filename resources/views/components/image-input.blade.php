@props(['name', 'label', 'hint' => null, 'required' => true, 'id' => null, 'capture' => false, 'maxMb' => 2, 'webp' => false])
@php
    $id ??= $name;
    $mimes = $webp ? ['image/jpeg', 'image/png', 'image/webp'] : ['image/jpeg', 'image/png'];
    $hint ??= ($webp ? 'JPG, PNG, atau WEBP' : 'JPG, JPEG, atau PNG').' · maks. '.$maxMb.' MB';
@endphp
<div x-data="{
        error: '', preview: null, fileName: '',
        pick(e) {
            const f = e.target.files[0];
            this.error = ''; this.preview = null; this.fileName = '';
            if (! f) return;
            if (! @js($mimes).includes(f.type)) { this.error = 'Format file tidak didukung ({{ $webp ? 'JPG, PNG, WEBP' : 'JPG, PNG' }}).'; e.target.value = ''; return; }
            if (f.size > {{ $maxMb }} * 1024 * 1024) { this.error = 'Ukuran ' + (f.size / 1048576).toFixed(1) + ' MB melebihi batas {{ $maxMb }} MB.'; e.target.value = ''; return; }
            this.fileName = f.name; this.preview = URL.createObjectURL(f);
        }
     }">
    <label for="{{ $id }}" class="label block">{{ $label }}@if ($required) <span class="text-rose-600">*</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ implode(',', $mimes) }}" @if ($capture) capture="environment" @endif @required($required) class="input mt-1" x-on:change="pick($event)">
    <p x-show="error" x-cloak x-text="error" role="alert" class="error-text"></p>
    <div x-show="preview" x-cloak class="mt-2 flex items-center gap-3">
        <img x-bind:src="preview" alt="Pratinjau {{ $label }}" class="h-16 rounded-lg border border-slate-200 object-cover">
        <span class="text-xs text-slate-500" x-text="fileName"></span>
    </div>
    <p class="pt-1 text-xs text-slate-500">{{ $hint }}</p>
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
