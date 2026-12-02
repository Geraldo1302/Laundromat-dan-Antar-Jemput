@props(['id' => 'payment_proof', 'name' => 'payment_proof', 'label' => 'Upload Bukti Pembayaran'])
<div x-data="{
        error: '', preview: null, fileName: '',
        pick(e) {
            const f = e.target.files[0];
            this.error = ''; this.preview = null; this.fileName = '';
            if (! f) return;
            if (! ['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { this.error = 'Format harus JPG, JPEG, PNG, atau WEBP.'; e.target.value = ''; return; }
            if (f.size > 2 * 1024 * 1024) { this.error = 'Ukuran ' + (f.size / 1048576).toFixed(1) + ' MB melebihi batas 2 MB.'; e.target.value = ''; return; }
            this.fileName = f.name; this.preview = URL.createObjectURL(f);
        }
     }" {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label block">{{ $label }} <span class="text-rose-600">*</span></label>
    <input id="{{ $id }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" required
           class="input mt-1" x-on:change="pick($event)" aria-describedby="{{ $id }}_hint">
    <p x-show="error" x-cloak x-text="error" role="alert" class="error-text"></p>
    <div x-show="preview" x-cloak class="mt-2 flex items-center gap-3">
        <img x-bind:src="preview" alt="Pratinjau bukti pembayaran" class="h-20 rounded-lg border border-slate-200 object-cover">
        <span class="text-xs text-slate-500" x-text="fileName"></span>
    </div>
    <p id="{{ $id }}_hint" class="pt-1 text-xs text-slate-500">Wajib untuk COD, Transfer, dan QRIS (JPG, JPEG, PNG, WEBP · maks. 2 MB).</p>
    @error($name)<p class="error-text">{{ $message }}</p>@enderror
</div>
