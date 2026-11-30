@extends('bookings.layout')
@section('content')
<div class="booking-heading"><div><p class="booking-eyebrow">CargoTrace / Bookings</p><h1>Orders &amp; payments</h1><p>Manage bookings before they enter the tracking workflow.</p></div>
@if(auth()->user()->role === \App\Enums\UserRole::CUSTOMER)<a class="button primary" href="{{ route('orders.create') }}">Book a shipment</a>@endif</div>
@if($summary !== null)
<section class="booking-panel">
    <form method="get" action="{{ route('orders.index') }}" class="booking-form">
        <label for="method">Payment method</label>
        <select id="method" name="method"><option value="">All methods</option>
            @foreach(\App\Models\SimulatedPayment::METHODS as $value => $label)
                <option value="{{ $value }}" @selected(request('method') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="button" type="submit">Filter</button>
    </form>
    <dl class="payment-totals">
        @foreach(['PAID', 'PENDING', 'FAILED', 'EXPIRED'] as $status)
            <div><dt>{{ ucfirst(strtolower($status)) }}</dt><dd>{{ $summary->get($status)->quantity ?? 0 }}</dd></div>
        @endforeach
        <div><dt>Confirmed booking value</dt><dd>IDR {{ number_format($summary->get('PAID')->amount ?? 0) }}</dd></div>
    </dl>
</section>
@endif
<section class="booking-panel">
@forelse($orders as $order)
    <article class="booking-order-row">
        <div><a class="booking-order-number" href="{{ route('orders.show', $order) }}">{{ $order->number }}</a><p>{{ $order->quote['route'] }}</p><small>@if(isset($order->quote['direction'])){{ str_replace('_', ' ', $order->quote['direction']) }} · @endif{{ $order->quote['mode'] }} · {{ $order->quote['service'] === 'Standard test tariff' ? 'Standard' : $order->quote['service'] }}@if(auth()->user()->role !== \App\Enums\UserRole::CUSTOMER) · {{ $order->customer->name }}@endif</small></div>
        <div><span class="booking-status {{ $order->paymentLabel() === 'PAID' ? 'is-paid' : '' }}">{{ $order->paymentLabel() === 'PAID' ? 'Paid' : ucfirst(strtolower($order->paymentLabel())) }}</span>@if($order->latestPayment)<small>{{ \App\Models\SimulatedPayment::METHODS[$order->latestPayment->method] ?? $order->latestPayment->method }}</small>@endif<p>{{ $order->shipment?->trashed() ? 'Shipment archived' : ($order->shipment_id ? 'Shipment created' : 'Not dispatched') }}</p></div>
        <div class="booking-row-total"><strong>IDR {{ number_format($order->total_idr) }}</strong><a href="{{ route('orders.show', $order) }}">View order</a></div>
    </article>
@empty
    <div class="booking-empty"><h2>No bookings yet</h2><p>@if(auth()->user()->role === \App\Enums\UserRole::CUSTOMER)Choose an origin and destination to calculate your first shipping quote.@else Customer bookings will appear here for scheduling after payment.@endif</p></div>
@endforelse
</section>
<div class="booking-pagination">{{ $orders->links() }}</div>
@endsection
