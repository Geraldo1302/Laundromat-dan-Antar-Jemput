@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
<div class="space-y-8"
     x-data="{
         selectedOrder: null,
         method: 'transfer',
         bank: 'bri',
         copied: '',
         openPay(order) {
             this.selectedOrder = order;
             this.method = ['cod', 'transfer', 'qris'].includes(order.payment_method) ? order.payment_method : 'transfer';
             this.bank = order.payment_bank || 'bri';
         },
         copyText(text, key) {
             navigator.clipboard.writeText(text);
             this.copied = key;
             setTimeout(() => this.copied = '', 2000);
         },
         rp(n) {
             return 'Rp ' + new Intl.NumberFormat('id-ID').format(n || 0);
         }
     }">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-800">Pembayaran</h1>
            <p class="text-sm text-slate-500">Kelola tagihan yang perlu dibayar dan lihat riwayat pembayaran Anda.</p>
        </div>
        <a href="{{ route('customer.orders.create') }}" class="btn-primary">+ Order Baru</a>
    </div>

    {{-- PERLU DIBAYAR --}}
    <section class="space-y-4">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-slate-800">Perlu Dibayar</h2>
            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                {{ $unpaidOrders->count() }}
            </span>
        </div>

        @forelse ($unpaidOrders as $order)
            @php
                $summaryServices = $order->items->pluck('service.name')->filter()->implode(', ');
                $totalWeight = $order->items->sum('quantity_or_weight');
            @endphp
            <div class="glass flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('customer.orders.show', $order) }}" class="font-mono text-sm font-bold text-slate-800 hover:text-sky-600">
                            {{ $order->order_code }}
                        </a>
                        @if ($order->payment_status === \App\Enums\PaymentStatus::PendingVerification)
                            <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-700">
                                Menunggu verifikasi admin
                            </span>
                        @elseif ($order->payment_status === \App\Enums\PaymentStatus::Rejected)
                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                Bukti ditolak
                            </span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                Belum Bayar
                            </span>
                        @endif
                    </div>

                    <p class="text-xl font-extrabold text-slate-900">@rupiah($order->total_price)</p>
                    <p class="text-xs text-slate-500">
                        {{ $summaryServices ?: 'Layanan Laundry' }}
                        @if ((float) $totalWeight > 0) · {{ rtrim(rtrim(number_format($totalWeight, 2, '.', ''), '0'), '.') }} kg @endif
                        · {{ $order->created_at->translatedFormat('d M') }}
                    </p>

                    @if ($order->payment_rejection_note)
                        <p class="text-xs text-rose-600">Alasan ditolak: {{ $order->payment_rejection_note }}</p>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    @if ($order->isWeighed())
                        <button type="button"
                                class="btn-primary btn-sm"
                                x-on:click="openPay({
                                    code: @js($order->order_code),
                                    total: @js((int) $order->total_price),
                                    payment_method: @js($order->payment_method?->value ?? 'transfer'),
                                    payment_bank: @js($order->payment_bank ?? 'bri'),
                                    action: @js(route('customer.payments.pay', $order))
                                })">
                            {{ $order->payment_proof ? 'Upload Ulang Bukti' : 'Bayar Sekarang' }}
                        </button>
                    @else
                        <span class="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                            Menunggu penimbangan petugas/admin
                        </span>
                    @endif
                </div>
            </div>
        @empty
            <div class="glass p-6 text-center text-sm text-slate-500">
                Tidak ada tagihan yang perlu dibayar saat ini.
            </div>
        @endforelse
    </section>

    {{-- MODAL BAYAR & UPLOAD BUKTI (COD, TRANSFER BRI/BCA, QRIS) --}}
    <div x-show="selectedOrder" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="wg-modal-panel glass-strong max-h-[90vh] w-full max-w-lg rounded-3xl shadow-2xl space-y-4 overflow-y-auto p-6" x-on:click.outside="selectedOrder = null">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div>
                    <p class="text-xs text-slate-500">Pembayaran Pesanan</p>
                    <h3 class="font-mono text-lg font-extrabold text-slate-800" x-text="selectedOrder?.code"></h3>
                </div>
                <button type="button" class="btn-ghost btn-sm" x-on:click="selectedOrder = null">✕</button>
            </div>

            <div class="rounded-xl bg-slate-100 p-3 text-sm">
                <span class="text-slate-600">Total Tagihan:</span>
                <span class="ml-1 text-base font-extrabold text-slate-900" x-text="rp(selectedOrder?.total)"></span>
            </div>

            <form method="POST" :action="selectedOrder?.action" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="label">Metode Pembayaran <span class="text-rose-600">*</span></label>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-xs font-semibold has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50">
                            <input type="radio" name="payment_method" value="cod" x-model="method" class="accent-sky-500">
                            <span>COD</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-xs font-semibold has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50">
                            <input type="radio" name="payment_method" value="transfer" x-model="method" class="accent-sky-500">
                            <span>Transfer</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-xs font-semibold has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50">
                            <input type="radio" name="payment_method" value="qris" x-model="method" class="accent-sky-500">
                            <span>QRIS</span>
                        </label>
                    </div>
                </div>

                <div x-show="method === 'transfer'" x-cloak class="space-y-2 rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 text-xs">
                    <p class="font-bold text-slate-800">Pilih Rekening Transfer:</p>
                    <x-bank-picker model="bank" />
                </div>

                <x-qris-box x-show="method === 'qris'" x-cloak x-bind:data-amount="selectedOrder?.total" />

                <div x-show="method === 'cod'" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    Pembayaran <strong>COD</strong> wajib menyertakan foto bukti pembayaran untuk dikonfirmasi admin.
                </div>

                <x-proof-input id="modal_payment_proof" />

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn-ghost btn-sm" x-on:click="selectedOrder = null">Batal</button>
                    <button type="submit" class="btn-primary btn-sm">Kirim Bukti Pembayaran</button>
                </div>
            </form>
        </div>
    </div>

    {{-- RIWAYAT PEMBAYARAN --}}
    <section class="glass space-y-4 p-6">
        <h2 class="text-base font-bold text-slate-800">Riwayat Pembayaran</h2>
        <div class="overflow-x-auto">
            <table class="table-glass">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Tgl Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($paidOrders as $paid)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-800">
                                <a href="{{ route('customer.orders.show', $paid) }}" class="hover:text-sky-600">{{ $paid->order_code }}</a>
                            </td>
                            <td class="font-semibold text-slate-800">@rupiah($paid->total_price)</td>
                            <td class="text-xs text-slate-600">
                                {{ $paid->payment_method?->label() }}
                                @if ($paid->payment_bank) ({{ strtoupper($paid->payment_bank) }}) @endif
                            </td>
                            <td>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Lunas</span>
                            </td>
                            <td class="text-xs text-slate-500">{{ optional($paid->paid_at ?? $paid->payment_verified_at)->translatedFormat('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-xs text-slate-500">Belum ada riwayat pembayaran lunas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection