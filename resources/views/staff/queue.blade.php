@extends('layouts.app')

@section('title', 'Antrean Operasional')

@section('content')
@php
    use App\Enums\OrderStatus;
    use App\Enums\PaymentMethod;
    use App\Http\Controllers\Staff\QueueController;
    use Illuminate\Support\Facades\Storage;

    $advanceLabel = fn (OrderStatus $s) => match ($s) {
        OrderStatus::Weighed => 'Mulai Cuci',
        OrderStatus::Washing => 'Lanjut Setrika',
        OrderStatus::Ironing => 'Tandai Siap',
        default => 'Lanjut',
    };

    // Konfirmasi pembayaran hanya untuk staff; admin yang membuka antrean hanya melihat.
    $canVerifyPayment = auth()->user()->isStaff();
    // Proses outlet (terima, timbang, cuci/setrika, serah terima) hanya staff; admin hanya melihat.
    $canOperate = auth()->user()->isStaff();
    $paymentRoutePrefix = 'staff.orders.payment';

    // Sub-panel (filter) per tab: berdasarkan status yang ada di tab tersebut.
    $unpaidCount = $orders->filter(fn ($o) => $o->isWeighed() && ! $o->isPaid())->count();
    $filters = collect(OrderStatus::forTab($tab))->map(fn (OrderStatus $st) => [
        'key' => $st->value,
        'label' => $st->shortLabel(),
        'count' => $orders->where('status', $st)->count(),
    ])->all();
@endphp

@if ($pendingProofs > 0)
    <div role="status" class="mb-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <x-icon name="banknote" class="mt-0.5 size-5 text-amber-600" />
        <span><strong>{{ $pendingProofs }} bukti pembayaran</strong> dari pelanggan menunggu verifikasi. Buka tab <em>Proses Outlet</em> / <em>Serah Terima</em>, lihat bukti, lalu setujui atau tolak.</span>
    </div>
@endif


<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">{{ QueueController::TABS[$tab] ?? 'Antrean Operasional' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Urut berdasarkan jadwal terdekat. Staff mengonfirmasi, menimbang, memproses, dan menyerahkan cucian.</p>
    </div>
</div>

@if ($errors->any())
    <div role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <ul class="list-inside list-disc">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    </div>
@endif

<div class="mt-6"
     x-data="{
        f: 'all',
        items: @js($orders->map(fn ($o) => ['s' => $o->status->value, 'u' => $o->isWeighed() && ! $o->isPaid()])->values()),
        show(s, u) { return this.f === 'all' || (this.f === 'unpaid' ? u : this.f === s); },
        get empty() { return this.items.length > 0 && this.items.filter(i => this.show(i.s, i.u)).length === 0; },
     }">

    {{-- Sub-panel / filter pada tab aktif --}}
    @if ($orders->isNotEmpty())
        <div class="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" role="tablist" aria-label="Filter antrean">
            <div class="inline-flex min-w-max gap-2">
                @php
                    $chips = [['all', 'Semua', $orders->count()]];
                    foreach ($filters as $fl) { $chips[] = [$fl['key'], $fl['label'], $fl['count']]; }
                    if (! in_array($tab, ['new', 'pickup'], true)) { $chips[] = ['unpaid', 'Belum lunas', $unpaidCount]; }
                @endphp
                @foreach ($chips as [$key, $label, $count])
                    <button type="button" role="tab" x-on:click="f = @js($key)"
                            x-bind:aria-selected="f === @js($key)"
                            x-bind:class="f === @js($key) ? 'border-sky-500 bg-sky-500 text-white shadow-md shadow-sky-200/70' : 'border-slate-200 bg-white text-slate-600 hover:border-sky-200 hover:bg-sky-50'"
                            class="flex items-center gap-2 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm font-semibold transition">
                        {{ $label }}
                        <span class="rounded-full bg-slate-900/10 px-2 py-0.5 text-xs">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <p x-cloak x-show="empty" class="card mt-4 p-8 text-center text-sm text-slate-500">Tidak ada pesanan pada filter ini.</p>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        @forelse ($orders as $order)
            @php
                $weighItems = $order->items->filter(fn ($i) => $i->service->isPerKg());
                $blockedByTransfer = $order->status === OrderStatus::Weighed
                    && $order->payment_method !== PaymentMethod::Cod && ! $order->isPaid();
                $blockedNoCourier = $order->status === OrderStatus::ReadyForDelivery && $order->isDelivery() && ! $order->delivery_courier_id;
                $blockedUnpaidDropoff = $order->status === OrderStatus::ReadyForDelivery && ! $order->isPaid() && ! ($order->isDelivery() && $order->payment_method === \App\Enums\PaymentMethod::Cod);
                $proofFile = $order->payment_proof
                    ?? $order->payment_proof_path
                    ?? $order->proof_path
                    ?? $order->bukti_pembayaran
                    ?? null;
            @endphp
            <article class="card p-5" x-data="{ weigh: false, rejectForm: false, showProof: true }" x-show="show(@js($order->status->value), @js($order->isWeighed() && ! $order->isPaid()))">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-base font-bold text-slate-800">{{ $order->order_code }}</p>
                        <p class="text-sm text-slate-600">{{ $order->customer->name }}
                            · <a href="tel:{{ $order->customer->phone }}" class="text-sky-600 hover:underline">{{ $order->customer->phone }}</a></p>
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        <x-status-badge :status="$order->status" :type="$order->service_type" />
                        <x-payment-badge :order="$order" />
                    </div>
                </div>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">{{ $order->isDropoff() ? 'Datang' : 'Jemput' }}</dt><dd class="text-slate-800">{{ $order->pickup_schedule->translatedFormat('D, d M · H:i') }}</dd></div>
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Alamat</dt><dd class="text-slate-800">{{ $order->pickup_address }} @if ($order->zoneLabel())<span class="text-xs text-slate-500">({{ $order->zoneLabel() }}{{ $order->distance_km !== null ? ' · '.number_format((float) $order->distance_km, 1, ',', '.').' km' : '' }})</span>@endif @if ($order->mapsUrl())<a href="{{ $order->mapsUrl() }}" target="_blank" rel="noopener" class="text-xs text-sky-600 hover:underline">Lihat peta</a>@endif</dd></div>
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Jenis</dt><dd class="text-slate-800">{{ $order->service_type->label() }}</dd></div>
                    @if ($order->isDelivery())
                        <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Kurir</dt><dd class="text-slate-800">Jemput: {{ $order->pickupCourier?->name ?? 'belum ditugaskan' }} · Antar: {{ $order->deliveryCourier?->name ?? 'belum ditugaskan' }}</dd></div>
                    @endif
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Layanan</dt>
                        <dd class="text-slate-800">@foreach ($order->items as $item){{ $item->service->name }} <span class="text-slate-500">({{ $item->quantityLabel() }})</span>@unless ($loop->last), @endunless @endforeach</dd></div>
                    @if ($order->notes)<div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Catatan</dt><dd class="text-amber-700">{{ $order->notes }}</dd></div>@endif
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Tagihan</dt>
                        <dd class="font-bold text-slate-800">@rupiah($order->total_price) <span class="text-xs font-normal text-slate-500">· {{ $order->payment_method->label() }}@if ($order->payment_bank) ({{ strtoupper($order->payment_bank) }})@endif{{ $order->isWeighed() ? '' : ' · estimasi' }}</span></dd></div>
                    @if ($order->handler)<div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Petugas</dt><dd class="text-slate-800">{{ $order->handler->name }}</dd></div>@endif
                </dl>

                {{-- Panel Bukti Pembayaran & Verifikasi / Penolakan --}}
                @if ($order->isWeighed() || $proofFile || $order->payment_rejection_note)
                    <div class="mt-4 space-y-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-700">Bukti & Verifikasi Pembayaran</p>
                                <p class="text-xs text-slate-500">
                                    Metode: <strong>{{ $order->payment_method->label() }}</strong>
                                    @if ($order->payment_bank) ({{ strtoupper($order->payment_bank) }}) @endif
                                </p>
                            </div>

                            @if ($proofFile)
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            class="btn-ghost btn-sm bg-white"
                                            x-on:click="showProof = !showProof">
                                        <span x-text="showProof ? 'Sembunyikan Bukti' : 'Lihat Bukti'"></span>
                                    </button>
                                    <a href="{{ $order->paymentProofUrl() }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn-ghost btn-sm bg-white">
                                        Buka Penuh
                                    </a>
                                </div>
                            @else
                                <span class="text-xs font-medium text-amber-700">Belum ada file bukti diunggah</span>
                            @endif
                        </div>

                        @if ($proofFile)
                            <div x-show="showProof" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white p-2.5">
                                <a href="{{ $order->paymentProofUrl() }}" target="_blank" rel="noopener" class="block">
                                    <img src="{{ $order->paymentProofUrl() }}"
                                         alt="Bukti pembayaran {{ $order->order_code }}"
                                         class="max-h-64 w-full rounded-lg object-contain">
                                </a>
                            </div>
                        @endif

                        @if ($order->payment_rejection_note)
                            <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                <strong>Alasan penolakan:</strong> {{ $order->payment_rejection_note }}
                            </div>
                        @endif

                        @if (! $order->isPaid() && ! $canVerifyPayment)
                            <p class="rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-500">Konfirmasi pembayaran dilakukan oleh staff.</p>
                        @elseif (! $order->isPaid() && ! $proofFile)
                            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">Menunggu pelanggan mengirim bukti pembayaran. Konfirmasi lunas baru bisa dilakukan setelah bukti diterima.</p>
                        @endif

                        @if (! $order->isPaid() && $canVerifyPayment && $proofFile)
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <form method="POST" action="{{ route($paymentRoutePrefix.'.approve', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-primary btn-sm">Konfirmasi Lunas</button>
                                </form>

                                <button type="button"
                                        class="btn-ghost btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50"
                                        x-on:click="rejectForm = !rejectForm">
                                    Tolak Pembayaran
                                </button>
                            </div>

                            <div x-show="rejectForm" x-cloak class="rounded-xl border border-rose-200 bg-white p-3.5">
                                <form method="POST" action="{{ route($paymentRoutePrefix.'.reject', $order) }}" class="space-y-2.5">
                                    @csrf
                                    @method('PATCH')
                                    <label for="reject_note_{{ $order->id }}" class="label block">
                                        Alasan Penolakan <span class="text-rose-600">*</span>
                                    </label>
                                    <input id="reject_note_{{ $order->id }}"
                                           name="payment_rejection_note"
                                           type="text"
                                           required
                                           maxlength="255"
                                           value="{{ old('payment_rejection_note', $order->payment_rejection_note) }}"
                                           placeholder="Contoh: Bukti transfer buram, nominal tidak sesuai, atau belum masuk"
                                           class="input">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="btn-ghost btn-sm" x-on:click="rejectForm = false">Batal</button>
                                        <button type="submit" class="btn btn-sm bg-rose-600 text-white hover:bg-rose-700">Kirim Penolakan</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Aksi satu klik --}}
                <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                    @if (! $canOperate)
                        <span class="text-xs text-slate-500">Hanya lihat. Proses outlet dikerjakan oleh staff.</span>
                    @elseif ($order->status === OrderStatus::PendingConfirmation)
                        <form method="POST" action="{{ route('staff.orders.confirm', $order) }}">@csrf
                            <button class="btn-primary btn-sm">Konfirmasi Pesanan</button></form>
                    @elseif ($order->status === OrderStatus::PendingPickup)
                        @if ($order->isDropoff())
                            <form method="POST" action="{{ route('staff.orders.receive', $order) }}">@csrf
                                <button class="btn-primary btn-sm">Terima Cucian di Outlet</button></form>
                        @else
                            <span class="text-xs text-amber-700">Menunggu kurir {{ $order->pickupCourier?->name ?? '(belum ditugaskan admin)' }} menjemput.</span>
                        @endif
                    @elseif ($order->status === OrderStatus::PickingUp)
                        <button type="button" class="btn-primary btn-sm" x-on:click="weigh = true">Periksa & Input Berat</button>
                    @elseif ($order->status === OrderStatus::ReadyForDelivery)
                        <form method="POST" action="{{ route('staff.orders.handover', $order) }}">@csrf
                            <button class="btn-primary btn-sm" @disabled($blockedNoCourier || $blockedUnpaidDropoff)>{{ $order->isDropoff() ? 'Serahkan ke Pelanggan' : 'Serahkan ke Kurir' }}</button></form>
                        @if ($blockedNoCourier)<span class="text-xs text-amber-700">Admin belum menugaskan kurir pengantar.</span>@endif
                        @if ($blockedUnpaidDropoff)<span class="text-xs text-amber-700">Pelanggan harus lunas sebelum cucian {{ $order->isDropoff() ? 'diambil' : 'diantar' }}.</span>@endif
                    @elseif ($order->status === OrderStatus::Delivering)
                        <span class="text-xs text-indigo-700">Dibawa kurir {{ $order->deliveryCourier?->name }}. Kurir mengonfirmasi saat cucian diterima.</span>
                    @else
                        <form method="POST" action="{{ route('staff.orders.advance', $order) }}">@csrf
                            <button class="btn-primary btn-sm" @disabled($blockedByTransfer)>{{ $advanceLabel($order->status) }}</button></form>
                        @if ($blockedByTransfer)<span class="text-xs text-amber-700">Menunggu pembayaran transfer/QRIS.</span>@endif
                    @endif
                    @can('viewNota', $order)
                        <a href="{{ route('staff.orders.nota', $order) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm ml-auto">Nota</a>
                    @endcan
                </div>

                {{-- Modal input timbangan --}}
                @if ($canOperate && $order->status === OrderStatus::PickingUp)
                    <div x-cloak x-show="weigh" x-transition.opacity class="fixed inset-0 z-50 grid place-items-center bg-slate-900/40 p-4 backdrop-blur-sm"
                         x-on:keydown.escape.window="weigh = false" role="dialog" aria-modal="true" aria-label="Input timbangan {{ $order->order_code }}">
                        <form method="POST" action="{{ route('staff.orders.weigh', $order) }}" class="wg-modal-panel rounded-3xl border border-sky-100 bg-white shadow-2xl w-full max-w-md p-6"
                              x-on:click.outside="weigh = false"
                              x-data="{
                                  w: @js($weighItems->mapWithKeys(fn ($i) => [$i->id => old('weights.'.$i->id, '')])),
                                  price: @js($weighItems->mapWithKeys(fn ($i) => [$i->id => $i->price_per_unit])),
                                  other: {{ (int) $order->items->reject(fn ($i) => $i->service->isPerKg())->sum('subtotal') + $order->delivery_fee }},
                                  get total() { return Object.keys(this.w).reduce((s, id) => s + Math.round((parseFloat(this.w[id]) || 0) * this.price[id]), this.other) },
                              }">
                            @csrf
                            <h3 class="text-lg font-bold text-slate-800">Periksa & timbang {{ $order->order_code }}</h3>
                            <p class="text-sm text-slate-500">{{ $order->customer->name }}</p>

                            <div class="mt-4 space-y-3">
                                @forelse ($weighItems as $item)
                                    <div>
                                        <label for="w{{ $item->id }}" class="label">{{ $item->service->name }} <span class="normal-case text-slate-500">· @rupiah($item->price_per_unit)/kg</span></label>
                                        <div class="flex items-center gap-2">
                                            <input id="w{{ $item->id }}" name="weights[{{ $item->id }}]" type="number" step="0.01" min="0.01" max="100"
                                                   x-model="w[{{ $item->id }}]" required class="input" placeholder="0.00" inputmode="decimal">
                                            <span class="text-sm text-slate-500">kg</span>
                                        </div>
                                    </div>
                                @empty
                                    <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Pesanan ini hanya berisi layanan per-pcs. Periksa kondisi pakaian lalu simpan.</p>
                                @endforelse
                            </div>

                            <div class="mt-5 rounded-xl border border-sky-400/20 bg-sky-50 p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Total tagihan (termasuk ongkir @rupiah($order->delivery_fee))</p>
                                <p class="text-2xl font-extrabold text-sky-600" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(total)">Rp 0</p>
                            </div>

                            <div class="mt-5 flex justify-end gap-2">
                                <button type="button" class="btn-ghost" x-on:click="weigh = false">Batal</button>
                                <button class="btn-primary">Simpan & Hitung Tagihan</button>
                            </div>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="card col-span-full p-10 text-center">
                <p class="text-lg font-semibold text-slate-800">Antrean kosong</p>
                <p class="mt-1 text-sm text-slate-500">Tidak ada pesanan di tab "{{ QueueController::TABS[$tab] }}".</p>
            </div>
        @endforelse
    </div>
</div>
@endsection