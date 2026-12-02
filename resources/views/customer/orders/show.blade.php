@extends('layouts.app')

@section('title', $order->order_code)

@section('content')
<a href="{{ route('customer.dashboard') }}" class="text-sm text-slate-500 hover:text-sky-600">← Kembali ke dashboard</a>

<div class="mt-3 flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-xs uppercase tracking-wide text-slate-500">Kode pesanan</p>
        <h1 class="font-mono text-3xl font-extrabold tracking-tight text-slate-800">{{ $order->order_code }}</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <x-status-badge :status="$order->status" :type="$order->service_type" class="text-sm" />
        <x-payment-badge :order="$order" class="text-sm" />
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    {{-- Live timeline --}}
    <section class="glass p-6 lg:col-span-2">
        <h2 class="mb-5 font-bold text-slate-800">Live Tracking</h2>
        <x-order-timeline :order="$order" />
    </section>

    <div class="space-y-6 lg:col-span-3">
        <section class="glass p-6">
            <h2 class="mb-4 font-bold text-slate-800">Rincian tagihan</h2>
            <div class="overflow-x-auto">
                <table class="table-glass">
                    <thead><tr><th>Layanan</th><th>Jumlah</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="font-medium text-slate-800">{{ $item->service->name }}</td>
                                <td>{{ $item->quantityLabel() }}</td>
                                <td class="text-right text-slate-500">@rupiah($item->price_per_unit)/{{ $item->service->unit->value }}</td>
                                <td class="text-right">{{ (float) $item->quantity_or_weight > 0 ? 'Rp '.number_format($item->subtotal, 0, ',', '.') : '—' }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="3" class="text-slate-600">Ongkos kirim @if ($order->zoneLabel())<span class="text-xs text-slate-500">({{ $order->zoneLabel() }}{{ $order->distance_km !== null ? ' · '.number_format((float) $order->distance_km, 1, ',', '.').' km' : '' }})</span>@endif</td>
                            <td class="text-right">@rupiah($order->delivery_fee)</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-right text-sm font-semibold text-slate-600">Total {{ $order->isWeighed() ? 'tagihan' : '(estimasi)' }}</td>
                            <td class="px-4 py-3 text-right text-lg font-extrabold text-sky-600">@rupiah($order->total_price)</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @unless ($order->isWeighed() || $order->status === \App\Enums\OrderStatus::Cancelled)
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">
                    Layanan kiloan dihitung setelah cucian ditimbang staff di outlet. Total di atas belum termasuk berat cucian.
                </p>
            @endunless

            @if (! $order->isPaid() && ! $order->isLocked())
                @if ($order->payment_method === \App\Enums\PaymentMethod::Transfer)
                    <div class="mt-4 rounded-xl border border-violet-200 bg-violet-50 p-4 text-sm text-violet-800">
                        <p class="font-semibold">Informasi Transfer ({{ strtoupper($order->payment_bank ?? 'Bank / DANA') }})</p>
                        <p class="mt-1 font-mono text-xs">@foreach (config('washgo.payment_banks') as [$bankName, $bankKey]){{ $bankName }}: {{ \App\Models\Setting::read($bankKey) }}@if (! $loop->last) · @endif @endforeach (a.n. {{ \App\Models\Setting::read('payment_account_holder') }})</p>
                        <p class="mt-1 text-xs"></p>
                        <p class="mt-1 text-xs">Cantumkan kode <span class="font-mono font-semibold">{{ $order->order_code }}</span>. Admin akan mengonfirmasi bukti pembayaran Anda.</p>
                    </div>
                @elseif ($order->payment_method === \App\Enums\PaymentMethod::Qris)
                    <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900">
                        <p class="font-semibold">Pembayaran QRIS / DANA</p>
                        <p class="mt-1 text-xs">No. DANA / QRIS: <span class="font-mono font-bold">{{ \App\Models\Setting::read('payment_dana_number') }}</span> (WashGo Laundry)</p>
                        @if (file_exists(public_path('images/qris-washgo.png')))
                            <img src="{{ asset('images/qris-washgo.png') }}" alt="QRIS WashGo" class="mt-2 h-36 w-36 rounded-lg border bg-white p-1.5 object-contain">
                        @endif
                    </div>
                @elseif ($order->payment_method === \App\Enums\PaymentMethod::Cod)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                        <p class="font-semibold">Pembayaran COD</p>
                        <p class="mt-1 text-xs">Bukti pembayaran COD wajib dilampirkan dan menunggu konfirmasi admin.</p>
                    </div>
                @endif
            @endif
        </section>

        <section class="glass space-y-4 p-6">
            <h2 class="font-bold text-slate-800">Informasi penjemputan & pembayaran</h2>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Alamat</dt><dd class="mt-0.5 text-slate-800">{{ $order->pickup_address }}</dd></div>
                <div><dt class="text-slate-500">{{ $order->isDropoff() ? 'Jadwal datang ke outlet' : 'Jadwal jemput' }}</dt><dd class="mt-0.5 text-slate-800">{{ $order->pickup_schedule->translatedFormat('l, d M Y · H:i') }}</dd></div>
                <div>
                    <dt class="text-slate-500">Pembayaran</dt>
                    <dd class="mt-0.5 font-medium text-slate-800">
                        {{ $order->payment_method->label() }}
                        @if ($order->payment_bank) ({{ strtoupper($order->payment_bank) }}) @endif
                        — {{ $order->payment_status->label() }}
                    </dd>
                </div>
                <div><dt class="text-slate-500">Jenis layanan</dt><dd class="mt-0.5 text-slate-800">{{ $order->service_type->label() }}</dd></div>
                <div><dt class="text-slate-500">Ditangani oleh</dt><dd class="mt-0.5 text-slate-800">{{ $order->handler?->name ?? 'Menunggu konfirmasi staff' }}</dd></div>
                @if ($order->isDelivery())
                    <div><dt class="text-slate-500">Kurir penjemput</dt><dd class="mt-0.5 text-slate-800">{{ $order->pickupCourier?->name ?? 'Belum ditugaskan' }}</dd></div>
                    <div><dt class="text-slate-500">Kurir pengantar</dt><dd class="mt-0.5 text-slate-800">{{ $order->deliveryCourier?->name ?? 'Belum ditugaskan' }}</dd></div>
                @endif
                @if ($order->notes)<div class="sm:col-span-2"><dt class="text-slate-500">Catatan</dt><dd class="mt-0.5 text-slate-800">{{ $order->notes }}</dd></div>@endif
            </dl>

            @if ($order->payment_rejection_note)
                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
                    <strong>Bukti Ditolak Admin:</strong> {{ $order->payment_rejection_note }}
                </div>
            @endif

            @if ($order->payment_proof)
                <div>
                    <p class="mb-1.5 text-xs font-medium text-slate-500">Bukti Pembayaran Terunggah</p>
                    <a href="{{ $order->paymentProofUrl() }}" target="_blank" rel="noopener">
                        <img src="{{ $order->paymentProofUrl() }}" alt="Bukti Pembayaran {{ $order->order_code }}" class="max-h-64 rounded-lg border border-slate-200">
                    </a>
                </div>
            @endif

            @if (! $order->isPaid() && ! $order->isLocked())
                <form method="POST" action="{{ route('customer.orders.payment-proof', $order) }}" enctype="multipart/form-data" class="space-y-3 border-t border-slate-100 pt-4"
                      x-data="{ method: @js(old('payment_method', $order->payment_method->value)) }">
                    @csrf
                    <div>
                        <label for="payment_method" class="label">Metode Pembayaran <span class="text-rose-600">*</span></label>
                        <select id="payment_method" name="payment_method" class="input" x-model="method" required>
                            @foreach (\App\Enums\PaymentMethod::cases() as $m)
                                <option value="{{ $m->value }}">{{ $m->label() }}</option>
                            @endforeach
                        </select>
                        @error('payment_method')<p class="error-text">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="method === 'transfer'" x-cloak>
                        <label for="payment_bank" class="label">Bank Tujuan Transfer <span class="text-rose-600">*</span></label>
                        <select id="payment_bank" name="payment_bank" class="input" x-bind:required="method === 'transfer'">
                            @foreach (config('washgo.payment_banks') as $code => [$bankName, $bankKey])
                                <option value="{{ $code }}" @selected(old('payment_bank', $order->payment_bank) === $code)>{{ $bankName }} — {{ \App\Models\Setting::read($bankKey) }} (a.n. {{ \App\Models\Setting::read('payment_account_holder') }})</option>
                            @endforeach
                        </select>
                        @error('payment_bank')<p class="error-text">{{ $message }}</p>@enderror
                    </div>

                    <x-qris-box x-show="method === 'qris'" x-cloak :amount="$order->total_price" />

                    <x-proof-input id="payment_proof_reupload" :label="$order->payment_proof ? 'Upload Ulang Bukti Pembayaran' : 'Upload Bukti Pembayaran'" />
                    <button type="submit" class="btn-primary btn-sm">Kirim Bukti Pembayaran</button>
                </form>
            @endif
        </section>

        @if ($order->deliveryProofUrl())
            <section class="glass p-6">
                <h2 class="font-bold text-slate-800">Bukti penerimaan cucian</h2>
                <p class="mt-1 text-xs text-slate-500">Foto yang diunggah kurir saat cucian diserahkan{{ $order->delivered_at ? ' ('.$order->delivered_at->translatedFormat('d M Y, H:i').')' : '' }}.</p>
                <a href="{{ $order->deliveryProofUrl() }}" target="_blank" rel="noopener" class="mt-3 block">
                    <img src="{{ $order->deliveryProofUrl() }}" alt="Bukti penerimaan {{ $order->order_code }}" loading="lazy" class="max-h-72 rounded-xl border border-slate-200 object-cover">
                </a>
            </section>
        @endif

        @if ($order->review)
            <section class="glass p-6">
                <h2 class="font-bold text-slate-800">Ulasan Anda</h2>
                <p class="mt-2 text-xl text-amber-500">{{ str_repeat('★', $order->review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $order->review->rating) }}</span></p>
                @if ($order->review->comment)<p class="mt-1 text-sm text-slate-700">{{ $order->review->comment }}</p>@endif
            </section>
        @else
            @can('review', $order)
                <section class="glass p-6" x-data="{ rating: {{ (int) old('rating', 0) }} }">
                    <h2 class="font-bold text-slate-800">Beri rating & ulasan</h2>
                    <form method="POST" action="{{ route('customer.orders.review', $order) }}" class="mt-3 space-y-3">
                        @csrf
                        <input type="hidden" name="rating" x-model="rating">
                        <div class="flex gap-1" role="radiogroup" aria-label="Rating">
                            @foreach (range(1, 5) as $n)
                                <button type="button" x-on:click="rating = {{ $n }}" aria-label="{{ $n }} bintang"
                                        x-bind:class="rating >= {{ $n }} ? 'text-amber-400' : 'text-slate-300'" class="text-3xl leading-none transition">★</button>
                            @endforeach
                        </div>
                        @error('rating')<p class="error-text">{{ $message }}</p>@enderror
                        <textarea name="comment" rows="3" maxlength="500" class="input" placeholder="Ceritakan pengalaman Anda (opsional)">{{ old('comment') }}</textarea>
                        @error('comment')<p class="error-text">{{ $message }}</p>@enderror
                        <button class="btn-primary btn-sm">Kirim Ulasan</button>
                    </form>
                </section>
            @endcan
        @endif

        <div class="flex flex-wrap gap-3">
            @can('viewNota', $order)
                <a href="{{ route('customer.orders.nota', $order) }}" target="_blank" rel="noopener" class="btn-primary">Lihat / Cetak Nota Digital</a>
            @endcan
            @if ($order->isWeighed() && ! $order->isPaid() && $order->status !== \App\Enums\OrderStatus::Cancelled)
                <p class="flex items-center rounded-full bg-amber-50 px-4 py-2 text-xs font-medium text-amber-700">Nota digital tersedia setelah pembayaran dikonfirmasi lunas.</p>
            @endif
            @can('cancel', $order)
                <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" data-confirm="Batalkan pesanan ini?" data-confirm-ok="Ya, batalkan" data-confirm-tone="danger">
                    @csrf
                    <button class="btn-danger">Batalkan Pesanan</button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection