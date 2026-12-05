@extends('bookings.layout')
@section('title', 'Order details')
@section('content')
<div class="booking-heading"><div><p class="booking-eyebrow">CargoTrace / Order details</p><h1>Order details</h1><p class="booking-reference">{{ $order->number }}</p></div><span class="booking-status {{ $order->paymentLabel() === 'PAID' ? 'is-paid' : '' }}">{{ $order->paymentLabel() === 'PAID' ? 'Paid' : ucfirst(strtolower($order->paymentLabel())) }}</span></div>
<div class="booking-columns">
<div class="booking-stack">
<section class="booking-panel"><h2>Consignment</h2><p class="booking-route">{{ $order->details['cargo'] }}</p><p>@if(isset($order->quote['direction'])){{ str_replace('_', ' ', $order->quote['direction']) }} · @endif{{ $order->quote['route'] }}</p><p>{{ $order->details['weight_kg'] }} kg · {{ $order->details['length_cm'] }} × {{ $order->details['width_cm'] }} × {{ $order->details['height_cm'] }} cm</p>
@if($order->quote['customs_required'] ?? false)<p class="booking-help">Cross-border documents and customs clearance must be confirmed before dispatch. Duties are not included in this quote.</p>@endif
<dl class="booking-contacts"><div><dt>Collection</dt><dd>{{ $order->details['sender_name'] }}<br>{{ $order->details['sender_phone'] }}<br>{{ $order->details['pickup_address'] }}</dd></div><div><dt>Delivery</dt><dd>{{ $order->details['recipient_name'] }}<br>{{ $order->details['recipient_phone'] }}<br>{{ $order->details['delivery_address'] }}</dd></div></dl>
</section>
@if($order->shipment_id)
<section class="booking-panel">
@if($order->shipment?->trashed())
<h2>Shipment archived</h2><p>This shipment has been archived. Your booking, payment history and invoice remain available.</p><p>{{ $order->shipment->shipment_number }}</p>
@elseif($order->shipment)
<h2>Shipment created</h2><p>Payment and dispatch are separate. Follow the recorded shipment status in your workspace.</p><a class="button" href="{{ url('/app?view=shipments&shipment='.$order->shipment_id) }}">{{ $order->shipment->shipment_number }}</a>
@else
<h2>Shipment unavailable</h2><p>Contact staff for help with the linked shipment. Your booking and invoice remain available.</p>
@endif
</section>
@elseif(auth()->user()->role !== \App\Enums\UserRole::CUSTOMER && $order->payment_status === 'PAID')
<section class="booking-panel"><h2>Schedule shipment</h2><p>Verify the addresses and route before assigning a carrier. Choose planned dates; exact times are not predicted.</p>
<form action="{{ route('orders.fulfill', $order) }}" method="post" class="booking-form">@csrf
<label for="carrier_id">Carrier</label><select id="carrier_id" name="carrier_id" required><option value="">Choose a carrier</option>@foreach($carriers as $carrier)<option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }}</option>@endforeach</select>
<label for="expected_departure_at">Planned departure date</label><input id="expected_departure_at" type="date" name="expected_departure_at" value="{{ old('expected_departure_at') }}" required>
<label for="expected_arrival_at">Estimated arrival date</label><input id="expected_arrival_at" type="date" name="expected_arrival_at" value="{{ old('expected_arrival_at') }}" required>
<button class="button primary" type="submit" @disabled($carriers->isEmpty())>Create operational shipment</button></form></section>
@elseif($order->payment_status === 'PAID')
<section class="booking-panel"><h2>Awaiting staff scheduling</h2><p>Staff will assign a carrier and planned departure date.</p></section>
@endif
@if(auth()->user()->role === \App\Enums\UserRole::CUSTOMER && $order->payment_status !== 'PAID')
<section class="booking-panel"><h2>Payment</h2>
@if($order->payment_due_at->isPast())
<p>The payment window has expired. Create a new booking for a fresh quote.</p><a class="button" href="{{ route('orders.create') }}">Book a shipment</a>
@else
<p class="booking-help">Confirm by {{ $order->payment_due_at->format('d M Y, H:i') }} UTC.</p>
<form action="{{ route('orders.pay', $order) }}" method="post" class="booking-form">
@csrf
<input type="hidden" name="idempotency_key" value="{{ $paymentToken }}">
<label for="method">Payment method</label>
<select id="method" name="method" required>
    @foreach(\App\Models\SimulatedPayment::METHODS as $value => $label)
        <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
    @endforeach
</select>
<div id="payment-instructions" aria-live="polite">
    <p data-payment="QRIS" hidden><svg width="32" height="32" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M2 2h8v8H2zm2 2v4h4V4zm10-2h8v8h-8zm2 2v4h4V4zM2 14h8v8H2zm2 2v4h4v-4z"/><path d="M13 13h4v4h-4zm5 4h4v5h-4zm-5 2h3v3h-3zm6-6h3v2h-3z"/></svg> <span>Confirm here without scanning a code.</span></p>
    <p data-payment="VIRTUAL_ACCOUNT" hidden><span>Booking reference</span> · {{ $order->number }}</p>
    <p data-payment="CARD" hidden>Confirm here without entering card details.</p>
    <p data-payment="CRYPTO" hidden>Confirm here without connecting a wallet.</p>
</div>
<p class="booking-help">Confirmation records the amount in CargoTrace. No funds are transferred.</p>
<button type="submit" class="button primary">Confirm payment</button></form>
@endif
</section>
@endif
<section class="booking-panel"><h2>Payment history</h2>
@forelse($order->payments as $payment)<div class="booking-history"><div><strong>{{ ucfirst(strtolower($payment->status)) }}</strong><p>{{ \App\Models\SimulatedPayment::METHODS[$payment->method] ?? $payment->method }} · CT-PAY-{{ $payment->id }}</p></div><div><strong>IDR {{ number_format($payment->amount_idr) }}</strong><p>{{ $payment->created_at->format('d M Y, H:i') }} UTC</p></div></div>@empty<p>No payment attempts yet.</p>@endforelse
</section>
</div>
<aside class="booking-panel booking-summary"><p class="booking-eyebrow">Order total</p><h2>Price breakdown</h2>@include('bookings.quote', ['quote' => $order->quote])
@if($order->payment_status === 'PAID')<a class="button primary" href="{{ route('orders.invoice', $order) }}">Download invoice</a>@endif
</aside>
</div>
@endsection
