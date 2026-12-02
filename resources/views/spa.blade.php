@extends('layouts.guest')

@section('title', 'WashGo SPA')

@section('content')
{{-- MODUL VII: App-shell SPA. Semua data via REST API /api/v1 (Bearer token), tanpa reload halaman. --}}
<div x-data="washgoSpa" x-cloak class="mx-auto max-w-3xl">
    <template x-if="! ready"><p class="text-slate-500">Memuat…</p></template>

    <template x-if="ready">
        <div>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">WashGo <span class="gradient-text">SPA</span></h1>
                    <p class="text-sm text-slate-500">Klien satu-halaman yang memakai REST API &amp; token.</p>
                </div>
                <template x-if="user">
                    <div class="flex items-center gap-2 text-sm">
                        <a href="#/orders" class="btn-ghost btn-sm">Pesanan</a>
                        <a href="#/orders/new" class="btn-primary btn-sm">+ Baru</a>
                        <button type="button" class="btn-ghost btn-sm" x-on:click="logout()">Keluar</button>
                    </div>
                </template>
            </div>

            <div x-show="error" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert" x-text="error"></div>
            <div x-show="flash" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" x-text="flash"></div>

            {{-- Login --}}
            <form x-show="route === 'login'" x-on:submit.prevent="doLogin()" class="glass-strong space-y-4 p-6">
                <h2 class="text-xl font-bold text-slate-800">Masuk</h2>
                <div><label class="label">Email</label><input type="email" class="input" x-model="login.email" required>
                    <p class="error-text" x-text="firstError('email')"></p></div>
                <div><label class="label">Password</label><input type="password" class="input" x-model="login.password" required></div>
                <button class="btn-primary w-full" x-bind:disabled="loading">Masuk</button>
                <p class="text-center text-sm text-slate-500">Belum punya akun? <a href="#/register" class="text-sky-600">Daftar</a></p>
            </form>

            {{-- Register --}}
            <form x-show="route === 'register'" x-on:submit.prevent="doRegister()" class="glass-strong space-y-4 p-6">
                <h2 class="text-xl font-bold text-slate-800">Daftar</h2>
                <template x-for="f in [['name','Nama','text'],['email','Email','email'],['phone','No. HP','tel'],['password','Password','password'],['password_confirmation','Ulangi password','password']]" :key="f[0]">
                    <div><label class="label" x-text="f[1]"></label>
                        <input class="input" :type="f[2]" x-model="register[f[0]]" required>
                        <p class="error-text" x-text="firstError(f[0])"></p></div>
                </template>
                <button class="btn-primary w-full" x-bind:disabled="loading">Daftar</button>
                <p class="text-center text-sm text-slate-500">Sudah punya akun? <a href="#/login" class="text-sky-600">Masuk</a></p>
            </form>

            <div x-show="route === 'forbidden'" class="glass p-6 text-center text-slate-600">
                SPA ini khusus pelanggan. Gunakan area <a href="/staff" class="text-sky-600">staff</a> / <a href="/admin" class="text-sky-600">admin</a>.
            </div>

            {{-- Daftar pesanan --}}
            <div x-show="route === 'orders'" class="space-y-3">
                <template x-for="o in orders" :key="o.order_code">
                    <a :href="'#/orders/' + o.order_code" class="glass flex items-center justify-between gap-3 p-4 hover:border-sky-300">
                        <div><p class="font-mono font-bold text-slate-800" x-text="o.order_code"></p>
                            <p class="text-xs text-slate-500" x-text="dt(o.created_at)"></p></div>
                        <div class="text-right"><span class="badge" :class="tone(o.status.value)" x-text="o.status.label"></span>
                            <p class="mt-1 text-sm font-semibold" x-text="rupiah(o.total_price)"></p></div>
                    </a>
                </template>
                <p x-show="! orders.length && ! loading" class="glass p-6 text-center text-slate-500">Belum ada pesanan.</p>
            </div>

            {{-- Form pesanan baru --}}
            <form x-show="route === 'new' && form" x-on:submit.prevent="submitOrder()" class="glass space-y-4 p-6">
                <h2 class="text-xl font-bold text-slate-800">Pesanan baru</h2>
                <template x-for="(row, i) in (form ? form.items : [])" :key="i">
                    <div class="flex gap-2">
                        <select class="input" x-model="row.service_id" required>
                            <option value="">— Layanan —</option>
                            <template x-for="s in services" :key="s.id"><option :value="s.id" x-text="s.name + ' — ' + rupiah(s.price) + '/' + s.unit"></option></template>
                        </select>
                        <input type="number" min="1" class="input max-w-24" x-model="row.quantity" x-show="serviceOf(row.service_id)?.unit === 'pcs'">
                        <button type="button" class="btn-ghost btn-sm" x-on:click="removeItem(i)">✕</button>
                    </div>
                </template>
                <p class="error-text" x-text="firstError('items') || firstError('items.0.service_id') || firstError('items.0.quantity')"></p>
                <button type="button" class="btn-ghost btn-sm" x-on:click="addItem()">+ Layanan</button>

                <template x-if="form">
                    <div class="space-y-4">
                        <div><label class="label">Alamat jemput (dari peta)</label>
                            <select class="input" x-model="form.address_id" required>
                                <option value="">— Pilih alamat —</option>
                                <template x-for="a in addresses" :key="a.id"><option :value="a.id" x-text="a.label + ' — ' + a.distance_km + ' km · ' + rupiah(a.fee)"></option></template>
                            </select>
                            <p class="text-xs text-slate-500" x-show="addresses.length === 0">Belum ada alamat. Tambahkan lewat peta di menu Alamat Saya (dashboard web).</p>
                            <p class="text-xs text-slate-600" x-show="selectedAddress" x-text="selectedAddress ? selectedAddress.zone + ' — ongkir ' + rupiah(selectedAddress.fee) : ''"></p>
                            <p class="error-text" x-text="firstError('address_id')"></p></div>
                        <div><label class="label">Jadwal jemput</label><input type="datetime-local" class="input" x-model="form.pickup_schedule" required>
                            <p class="error-text" x-text="firstError('pickup_schedule')"></p></div>
                        <div><label class="label">Catatan</label><input class="input" x-model="form.notes"></div>
                        <div><label class="label">Pembayaran</label>
                            <select class="input" x-model="form.payment_choice"><option value="cod">COD</option><option value="transfer:bri">Transfer BRI</option><option value="transfer:bca">Transfer BCA</option><option value="qris">QRIS</option></select></div>
                        <div class="flex items-center justify-between">
                            <p class="text-sm text-slate-500">Estimasi: <span class="font-bold text-slate-800" x-text="rupiah(estimate)"></span></p>
                            <button class="btn-primary" x-bind:disabled="loading">Buat Pesanan</button>
                        </div>
                    </div>
                </template>
            </form>

            {{-- Detail + live timeline --}}
            <div x-show="route === 'detail'">
                <template x-if="order">
                    <div class="space-y-4">
                        <div class="glass p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-mono text-xl font-bold text-slate-800" x-text="order.order_code"></p>
                                <span class="badge" :class="tone(order.status.value)" x-text="order.status.label"></span>
                            </div>
                            <p class="mt-2 text-sm text-slate-500" x-text="order.pickup_address"></p>
                            <ul class="mt-3 space-y-1 text-sm">
                                <template x-for="i in order.items" :key="i.id">
                                    <li class="flex justify-between"><span x-text="i.service + ' (' + i.quantity_label + ')'"></span><span x-text="rupiah(i.subtotal)"></span></li>
                                </template>
                                <li class="flex justify-between text-slate-500"><span>Ongkir</span><span x-text="rupiah(order.delivery_fee)"></span></li>
                                <li class="flex justify-between border-t border-slate-100 pt-2 font-bold text-sky-600"><span>Total</span><span x-text="rupiah(order.total_price)"></span></li>
                            </ul>
                            <button type="button" class="btn-danger btn-sm mt-4" x-show="order.status.value === 'pending_pickup'" x-on:click="cancelOrder()">Batalkan</button>
                        </div>
                        <div class="glass p-5">
                            <template x-for="s in steps()" :key="s.value">
                                <div class="flex gap-3 py-2">
                                    <span class="mt-1 size-3 shrink-0 rounded-full" :class="s.reached ? 'bg-sky-400' : 'bg-white/15'"></span>
                                    <div><p class="text-sm font-semibold" :class="s.reached ? 'text-slate-800' : 'text-slate-500'" x-text="s.label"></p>
                                        <p class="text-xs text-slate-500" x-text="dt(s.at)"></p></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
@endsection
