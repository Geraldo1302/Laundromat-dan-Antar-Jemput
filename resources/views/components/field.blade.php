@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])
@php
    // Atribut validasi sisi-klien bawaan menurut jenis kolom (bisa ditimpa lewat atribut komponen).
    $defaults = ['class' => 'input'];
    if (in_array($type, ['text', 'email', 'tel', 'search'], true)) {
        $defaults['maxlength'] = 255;
    }
    if ($type === 'email') {
        $defaults['inputmode'] = 'email';
    }
    if ($type === 'tel') {
        $defaults += [
            'inputmode' => 'tel', 'minlength' => 9, 'maxlength' => 16,
            'pattern' => '^(\+62|62|0)8[1-9][0-9]{6,10}$',
            'data-pattern-message' => 'Nomor HP tidak valid. Contoh: 081234298880',
        ];
    }
    if ($name === 'name') {
        $defaults['minlength'] = 3;
        $defaults['maxlength'] = 100;
    }
    if (in_array($name, ['password', 'password_confirmation'], true) && ! request()->routeIs('login')) {
        $defaults['minlength'] = 8;
        $defaults['maxlength'] = 72;
    }
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="label">{{ $label }}@if ($required)<span class="text-sky-500"> *</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           value="{{ $type === 'password' ? '' : old($name, $value) }}"
           @required($required)
           @if ($errors->has($name)) aria-invalid="true" @endif
           {{ $attributes->except('class')->merge($defaults) }}>
    @if ($hint)<p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>@endif
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
