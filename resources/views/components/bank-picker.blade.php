@props(['model' => 'paymentBank'])
{{-- Pilihan tujuan transfer (bank & DANA). Butuh variabel copied + fungsi copyText() dari komponen Alpine induk. --}}
<div class="grid gap-3 sm:grid-cols-2">
    @foreach (config('washgo.payment_banks') as $code => [$name, $settingKey])
        @php $number = \App\Models\Setting::read($settingKey); @endphp
        <label class="flex cursor-pointer flex-col justify-between rounded-lg border border-slate-200 bg-white p-3.5 has-[:checked]:border-sky-500 has-[:checked]:ring-1 has-[:checked]:ring-sky-500">
            <div>
                <div class="flex items-center gap-2 font-bold text-slate-800">
                    <input type="radio" name="payment_bank" value="{{ $code }}" x-model="{{ $model }}" class="accent-sky-500">
                    <span>{{ $code === 'dana' ? 'DANA' : 'Bank '.$name }}</span>
                </div>
                <p class="mt-2 font-mono text-base font-bold text-slate-900">{{ $number }}</p>
                <p class="text-xs text-slate-500">a.n. {{ \App\Models\Setting::read('payment_account_holder') }}</p>
            </div>
            <button type="button" x-on:click.prevent="copyText('{{ $number }}', '{{ $code }}')" class="mt-2 w-fit rounded bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-200">
                <span x-text="copied === '{{ $code }}' ? 'Tersalin ✓' : 'Salin No. {{ $name }}'"></span>
            </button>
        </label>
    @endforeach
</div>
