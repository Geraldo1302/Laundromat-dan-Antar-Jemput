@extends('layouts.app')

@section('title', 'Pesan Laundry')

@section('content')
@php
    $servicesJs = $services->mapWithKeys(fn ($s) => [$s->id => ['unit' => $s->unit->value, 'price' => $s->price]]);
    $addressesJs = $addresses->mapWithKeys(fn ($a) => [$a->id => ['label' => $a->label, 'address' => $a->address] + $quotes[$a->id]]);
    $defaultAddressId = $preselected ?? $addresses->firstWhere('is_default', true)?->id ?? $addresses->first()?->id;
    $rows = old('items', [['service_id' => '', 'quantity' => 1]]);
    $itemErrors = collect($errors->messages())->filter(fn ($m, $k) => str_starts_with($k, 'items'))->flatten();
@endphp

<div class="mx-auto max-w-3xl">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Buat Pesanan Laundry</h1>
    <p class="mt-1 text-sm text-slate-500">Berat cucian ditimbang staff saat cucian tiba di outlet; tagihan final dihitung otomatis.</p>

    <form method="POST" action="{{ route('customer.orders.store') }}" class="mt-6 space-y-6"
          x-on:submit="try { sessionStorage.removeItem(rowsKey) } catch (e) {}"
          x-data="{
              services: @js($servicesJs),
              rows: @js(array_values($rows)),
              serviceType: @js((string) old('service_type', 'delivery')),
              addresses: @js($addressesJs),
              addressId: @js((string) old('address_id', $defaultAddressId)),
              paymentMethod: @js((string) old('payment_method', 'cod')),
              paymentBank: @js((string) old('payment_bank', 'bri')),
              copied: '',
              rowsKey: 'wg:orderrows:' + (document.body.dataset.user || 'guest'),
              init() {
                  @if (old('items') === null)
                  try {
                      const saved = JSON.parse(sessionStorage.getItem(this.rowsKey) || 'null');
                      if (Array.isArray(saved) && saved.length) {
                          this.rows = saved.slice(0, 10).map(r => ({ service_id: String(r.service_id ?? ''), quantity: r.quantity || 1 }));
                      }
                  } catch (e) {}
                  @endif
                  this.$watch('rows', (v) => { try { sessionStorage.setItem(this.rowsKey, JSON.stringify(v)); } catch (e) {} });
              },
              unit(row) { return this.services[row.service_id]?.unit ?? null },
              add() { if (this.rows.length < 10) this.rows.push({ service_id: '', quantity: 1 }) },
              remove(i) { if (this.rows.length > 1) this.rows.splice(i, 1) },
              get quote() { return this.addresses[this.addressId] ?? null },
              get fee() { return this.serviceType === 'delivery' ? (this.quote?.fee ?? 0) : 0 },
              get pcsTotal() { return this.rows.reduce((s, r) => this.unit(r) === 'pcs' ? s + this.services[r.service_id].price * (parseInt(r.quantity) || 0) : s, 0) },
              get hasKg() { return this.rows.some(r => this.unit(r) === 'kg') },
              rp(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n) },
              copyText(text, key) {
                  navigator.clipboard.writeText(text);
                  this.copied = key;
                  setTimeout(() => this.copied = '', 2000);
              }
          }">
        @csrf

        <section class="glass space-y-4 p-6">
            <h2 class="font-bold text-slate-800">1. Pilih layanan</h2>
            <template x-for="(row, i) in rows" :key="i">
                <div class="grid items-start gap-3 sm:grid-cols-[1fr_9rem_auto]">
                    <select class="input" :name="`items[${i}][service_id]`" x-model="row.service_id" required aria-label="Layanan">
                        <option value="">— Pilih layanan —</option>
                        @foreach ($services as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} — @rupiah($s->price)/{{ $s->unit->value }}</option>
                        @endforeach
                    </select>
                    <div>
                        <input type="number" min="1" max="100" class="input" :name="`items[${i}][quantity]`" x-model="row.quantity" x-show="unit(row) === 'pcs'" placeholder="Jumlah" aria-label="Jumlah pcs">
                        <p x-show="unit(row) === 'kg'" class="pt-2.5 text-xs text-slate-500">Ditimbang di outlet</p>
                    </div>
                    <button type="button" class="btn-ghost btn-sm" x-on:click="remove(i)" x-show="rows.length > 1" aria-label="Hapus baris">✕</button>
                </div>
            </template>
            @foreach ($itemErrors as $message)<p class="error-text">{{ $message }}</p>@endforeach
            <button type="button" class="btn-ghost btn-sm" x-on:click="add()">+ Tambah layanan</button>
        </section>

        <section class="glass space-y-4 p-6">
            <h2 class="font-bold text-slate-800">2. Cara penyerahan & jadwal</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($serviceTypes as $type)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-100 bg-slate-50 p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50">
                        <input type="radio" name="service_type" value="{{ $type->value }}" x-model="serviceType" class="mt-1 accent-sky-500">
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">{{ $type->label() }}</span>
                            <span class="block text-xs text-slate-500">{{ $type === \App\Enums\ServiceType::Delivery ? 'Kurir menjemput & mengantar ke alamat Anda (ada ongkir).' : 'Anda datang ke outlet & mengambil sendiri. Tanpa ongkir.' }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('service_type')<p class="error-text">{{ $message }}</p>@enderror

            <div x-show="serviceType === 'delivery'" x-cloak class="space-y-4">
                <div>
                    <label for="address_id" class="label">Alamat penjemputan <span class="text-sky-600">*</span></label>
                    @if ($addresses->isEmpty())
                        <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">Anda belum punya alamat tersimpan.
                            <a href="{{ route('customer.addresses.create') }}" class="font-semibold underline">Tambah alamat lewat peta</a>, lalu kembali ke halaman ini.</p>
                    @else
                        <select id="address_id" name="address_id" class="input" x-model="addressId" x-bind:required="serviceType === 'delivery'">
                            @foreach ($addresses as $a)<option value="{{ $a->id }}">{{ $a->label }} — {{ \Illuminate\Support\Str::limit($a->address, 50) }} ({{ number_format((float) $quotes[$a->id]['distance_km'], 1, ',', '.') }} km)</option>@endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500"><a href="{{ route('customer.addresses.index') }}" class="text-sky-600 hover:underline">Kelola alamat & peta</a> · Titik peta ikut tersimpan untuk kurir.</p>
                    @endif
                    @error('address_id')<p class="error-text">{{ $message }}</p>@enderror
                    @error('pickup_address')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div x-show="quote" x-cloak class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm">
                    <p class="font-semibold text-slate-800">Jarak ke outlet: <span x-text="quote ? Number(quote.distance_km).toFixed(1).replace('.', ',') + ' km' : ''"></span>
                        · <span x-text="quote?.zone"></span></p>
                    <p class="mt-1 text-slate-600">Ongkos antar-jemput: <strong class="text-sky-700" x-text="rp(fee)"></strong>
                        <span class="text-xs text-slate-500">(dihitung otomatis dari titik peta)</span></p>
 <p x-show="quote && quote.extra_km > 0" x-cloak class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800"
                       x-text="quote ? 'Melebihi 12 km: +' + quote.extra_km + ' km × ' + rp({{ (int) $tariff['extra_per_km'] }}) + ' = ' + rp(quote.extra_fee) + ' (tambahan ' + rp({{ (int) $tariff['extra_per_km'] }}) + ' per 1 km)' : ''"></p>
                    <p x-show="quote && ! quote.within_range" class="mt-1 text-xs font-semibold text-rose-600">Alamat ini di luar jangkauan antar-jemput ({{ $tariff['max_km'] }} km). Pilih antar sendiri atau alamat lain.</p>
                </div>
                <p class="text-xs text-slate-500">Tarif: @foreach ($tariff['zones'] as $z){{ $z['label'] }} ({{ $z['range'] }}) @rupiah($z['fee']) · @endforeach di atas 12 km +@rupiah($tariff['extra_per_km'])/km.</p>
            </div>

            <p x-show="serviceType === 'dropoff'" x-cloak class="rounded-xl bg-sky-50 p-3 text-sm text-sky-800">
                Antar cucian ke: <strong>{{ \App\Models\Setting::read('business_address') }}</strong> ({{ \App\Models\Setting::read('business_hours') }}).
            </p>

            <div>
                <label for="pickup_schedule" class="label"><span x-text="serviceType === 'delivery' ? 'Jadwal penjemputan' : 'Jadwal datang ke outlet'"></span> <span class="text-sky-600">*</span></label>
                <input id="pickup_schedule" name="pickup_schedule" type="datetime-local" required class="input"
                min="{{ now()->addHours((int) (\App\Models\Setting::read('ops_min_lead_hours') ?? 0))->format('Y-m-d\TH:i') }}"
                max="{{ now()->addDays((int) (\App\Models\Setting::read('ops_max_days') ?? 0))->format('Y-m-d\TH:i') }}"
                value="{{ old('pickup_schedule') }}">
                <p class="mt-1 text-xs text-slate-500">Pukul {{ sprintf('%02d.00–%02d.00', \App\Models\Setting::read('ops_open_hour'), \App\Models\Setting::read('ops_close_hour')) }}, maksimal {{ \App\Models\Setting::read('ops_max_days') }} hari ke depan.</p>
                @error('pickup_schedule')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="notes" class="label">Catatan khusus</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Mis. pisahkan pakaian putih, ada noda di kemeja biru">{{ old('notes') }}</textarea>
                @error('notes')<p class="error-text">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="glass space-y-4 p-6">
            <h2 class="font-bold text-slate-800">3. Metode pembayaran</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach (\App\Enums\PaymentMethod::cases() as $method)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-100 bg-slate-50 p-4 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50">
                        <input type="radio" name="payment_method" value="{{ $method->value }}" x-model="paymentMethod" class="accent-sky-500">
                        <span class="text-sm font-semibold text-slate-800">{{ $method->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('payment_method')<p class="error-text">{{ $message }}</p>@enderror

            <div x-show="paymentMethod === 'transfer'" x-cloak class="space-y-3 rounded-xl border border-sky-200 bg-sky-50/70 p-4 text-sm">
                <p class="font-semibold text-slate-800">Pilih Rekening Transfer WashGo:</p>
                <x-bank-picker model="paymentBank" />
                @error('payment_bank')<p class="error-text">{{ $message }}</p>@enderror
            </div>

            <x-qris-box x-show="paymentMethod === 'qris'" x-cloak />

            <p class="text-xs text-slate-500">
                Upload bukti pembayaran dilakukan setelah cucian ditimbang oleh petugas/admin pada menu <strong>Transaksi</strong> / detail pesanan.
            </p>
        </section>

        <section class="glass-strong p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="text-sm">
                    <p class="text-slate-500">Estimasi saat ini <span x-show="hasKg">(belum termasuk cucian kiloan)</span></p>
                    <p class="text-2xl font-extrabold text-slate-800" x-text="rp(pcsTotal + fee)">Rp 0</p>
                    <p class="text-xs text-slate-500">Ongkir <span x-text="rp(fee)"></span> · Total final setelah cucian ditimbang</p>
                </div>
                <button class="btn-primary px-6 py-3">Buat Pesanan</button>
            </div>
        </section>
    </form>
</div>
@endsection
