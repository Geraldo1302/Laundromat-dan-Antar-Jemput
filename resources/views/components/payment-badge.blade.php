@props(['order'])
<span {{ $attributes->class(['badge whitespace-nowrap', $order->isPaid() ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700']) }}>
    {{ $order->payment_status->label() }}
</span>
