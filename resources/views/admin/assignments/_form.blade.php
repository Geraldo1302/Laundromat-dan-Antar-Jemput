{{-- Form penugasan kurir. Variabel: $order, $couriers, $task (pickup|delivery) --}}
@php
    $field = $task === 'pickup' ? 'pickupCourier' : 'deliveryCourier';
    $currentId = $task === 'pickup' ? $order->pickup_courier_id : $order->delivery_courier_id;
@endphp
<form method="POST" action="{{ route('admin.assignments.store', $order) }}" class="flex flex-wrap items-center gap-2">
    @csrf
    <input type="hidden" name="task" value="{{ $task }}">
    <select name="courier_id" class="input max-w-[12rem] py-1.5" required aria-label="Pilih kurir">
        <option value="">— Pilih kurir —</option>
        @foreach ($couriers as $c)
            <option value="{{ $c->id }}" @selected($currentId === $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    @error('courier_id')<p class="w-full text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
    <button class="btn-primary btn-sm">{{ $order->{$field} ? 'Ganti' : 'Tugaskan' }}</button>
</form>
