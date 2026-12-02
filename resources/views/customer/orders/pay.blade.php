@extends('layouts.app')

@section('title', 'Pembayaran Tagihan')

@section('content')
@php
    $defaultMethod = in_array($order->payment_method?->value, ['cod', 'transfer', 'qris'], true)
        ? $order->payment_method->value
        : 'transfer';
    $defaultBank = array_key_exists((string) $order->payment_bank, config('washgo.payment_banks'))
        ? $order->payment_bank
        : 'bri';
@endphp

<div class="mx-auto max-w-2xl space-y-7"
     x-data="{
         method: @js(old('payment_method', $defaultMethod)),
         bank: @js(old('payment_bank', $defaultBank)),
         copied: '',
         copyText(val, key) {
             navigator.clipboard.writeText(val);
             this.copied = key;
             setTimeout(() => this.copied = '', 2000);
         }
     }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <p class="text-xs font-medium text-slate-500">Pembayaran Tagihan</p>
            <h1 class="font-mono text-2xl font-extrabold text-slate-800">{{ $order->order_code }}</h1>
        </div>
        <a href="{{ route('customer.dashboard') }}#transaksi" class="btn-ghost btn-sm">← Kembali ke Transaksi</a>
    </div>

    <div class="card space-y-6 p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-slate-50 p-5">
            <div class="space-y-1">
                <p class="text-xs font-medium text-slate-500">Total Tagihan</p>
                <p class="text-2xl font-extrabold text-slate-900">@rupiah($order->total_price)</p>
            </div>
            <x-payment-badge :order="$order" />
        </div>

        @if ($order->payment_rejection_note)
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs leading-relaxed text-rose-700">
                <strong>Bukti sebelumnya ditolak admin:</strong> {{ $order->payment_rejection_note }}
            </div>
        @endif

        <form method="POST" action="{{ route('customer.orders.payment-proof', $order) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="space-y-2.5">
                <p class="label block">Metode Pembayaran <span class="text-rose-600">*</span></p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-sm font-semibold transition has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 has-[:checked]:text-sky-700">
                        <input type="radio" name="payment_method" value="cod" x-model="method" class="accent-sky-500">
                        <span>COD</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-sm font-semibold transition has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 has-[:checked]:text-sky-700">
                        <input type="radio" name="payment_method" value="transfer" x-model="method" class="accent-sky-500">
                        <span>Transfer</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-4 py-3.5 text-sm font-semibold transition has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 has-[:checked]:text-sky-700">
                        <input type="radio" name="payment_method" value="qris" x-model="method" class="accent-sky-500">
                        <span>QRIS</span>
                    </label>
                </div>
                @error('payment_method')<p class="error-text">{{ $message }}</p>@enderror
            </div>

            <div x-show="method === 'transfer'" x-cloak class="space-y-3 rounded-2xl border border-sky-200 bg-sky-50/70 p-4 text-xs">
                <p class="font-bold text-slate-800">Pilih Rekening Transfer:</p>
                <x-bank-picker model="bank" />
                @error('payment_bank')<p class="error-text">{{ $message }}</p>@enderror
            </div>

            <x-qris-box x-show="method === 'qris'" x-cloak :amount="$order->total_price" />

            <div x-show="method === 'cod'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs leading-relaxed text-amber-900">
                Pembayaran <strong>COD</strong> wajib menyertakan foto bukti pembayaran untuk dikonfirmasi admin.
            </div>

            <x-proof-input />

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('customer.dashboard') }}#transaksi" class="btn-ghost btn-sm">Batal</a>
                <button type="submit" class="btn-primary btn-sm">Kirim Bukti Pembayaran</button>
            </div>
        </form>
    </div>
</div>
@endsection