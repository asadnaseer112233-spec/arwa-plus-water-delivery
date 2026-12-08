@php
    $riders = $riders ?? \App\Models\DeliveryPersonnel::active()->orderBy('name')->get();
    $compact = $compact ?? true;
    $canDispatch = ! $order->isCancelled() && $order->status !== \App\Models\Order::STATUS_DELIVERED;
@endphp

@if(! $canDispatch)
    <span class="badge badge-soft-secondary">No action needed</span>
@elseif($riders->isEmpty())
    <a href="{{ route('admin.deliveries.personnel') }}" class="btn btn-sm btn-outline-admin">
        <i class="bi bi-person-plus me-1"></i> Add a rider first
    </a>
@else
    <form method="POST" action="{{ route('admin.orders.quick-dispatch', $order) }}" class="{{ $compact ? '' : 'mt-2' }}">
        @csrf
        <label class="visually-hidden" for="rider-{{ $order->id }}">Choose a rider for {{ $order->order_number }}</label>
        <select class="form-select form-select-sm mb-1" id="rider-{{ $order->id }}" name="delivery_personnel_id" required>
            <option value="">Choose rider…</option>
            @foreach($riders as $rider)
                <option value="{{ $rider->id }}" @selected($order->assignment?->delivery_personnel_id === $rider->id)>
                    {{ $rider->name }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn {{ $compact ? 'btn-sm ' : '' }}btn-admin w-100">
            <i class="bi bi-send me-1"></i> Confirm &amp; send rider
        </button>
    </form>
@endif
