@props(['amount' => null])
@php
    $qris = \App\Models\Setting::qrisUrl();
    $dana = \App\Models\Setting::read('payment_dana_number');
@endphp
<div {{ $attributes->merge(['class' => 'space-y-3 rounded-2xl border border-sky-200 bg-sky-50/70 p-4 text-xs']) }}
     x-data="{ copied: false, copy() { navigator.clipboard?.writeText(@js($dana)); this.copied = true; setTimeout(() => this.copied = false, 2000); } }">
    <p class="font-bold text-slate-800">Scan QRIS atau bayar ke nomor DANA:</p>
    <div class="flex flex-wrap items-center gap-4">
        @if ($qris)
            <a href="{{ $qris }}" target="_blank" rel="noopener" title="Klik untuk memperbesar">
                <img src="{{ $qris }}" alt="QRIS pembayaran {{ \App\Models\Setting::read('business_name') }}" class="h-44 w-44 rounded-xl border border-slate-200 bg-white p-1.5 object-contain">
            </a>
        @else
            <p class="max-w-[11rem] rounded-xl border border-dashed border-slate-300 bg-white p-4 text-slate-500">Gambar QRIS belum tersedia. Silakan bayar ke nomor DANA.</p>
        @endif
        <div class="space-y-2">
            <p class="text-slate-500">No. DANA / QRIS</p>
            <p class="font-mono text-base font-bold text-slate-900">{{ $dana }}</p>
            <p class="text-slate-500">a.n. {{ \App\Models\Setting::read('payment_account_holder') }}</p>
            @if ($amount)<p class="font-semibold text-slate-800">Nominal: @rupiah($amount)</p>@endif
            <button type="button" x-on:click.prevent="copy()" class="rounded-lg bg-white px-3 py-1.5 text-[11px] font-medium text-slate-700 shadow-2xs hover:bg-slate-50">
                <span x-text="copied ? 'Tersalin ✓' : 'Salin Nomor'"></span>
            </button>
        </div>
    </div>
    <p class="text-slate-500">Setelah membayar, unggah tangkapan layar bukti pembayaran di bawah ini.</p>
</div>
