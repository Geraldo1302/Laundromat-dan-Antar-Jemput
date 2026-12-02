@props(['status', 'type' => null])
@php
    $tones = [
        'amber' => 'border-amber-200 bg-amber-50 text-amber-700',
        'sky' => 'border-sky-200 bg-sky-50 text-sky-700',
        'violet' => 'border-violet-200 bg-violet-50 text-violet-700',
        'cyan' => 'border-cyan-200 bg-cyan-50 text-cyan-700',
        'indigo' => 'border-indigo-200 bg-indigo-50 text-indigo-700',
        'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'rose' => 'border-rose-200 bg-rose-50 text-rose-700',
    ];
@endphp
<span {{ $attributes->class(['badge whitespace-nowrap', $tones[$status->tone()]]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>{{ $status->labelFor($type) }}
</span>
