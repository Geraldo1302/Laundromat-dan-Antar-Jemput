@props(['name'])
<section id="panel-{{ $name }}" role="tabpanel" x-cloak x-show="panel === '{{ $name }}'"
         x-transition.opacity.duration.150ms
         {{ $attributes->class(['mt-6 space-y-6']) }}>
    {{ $slot }}
</section>
