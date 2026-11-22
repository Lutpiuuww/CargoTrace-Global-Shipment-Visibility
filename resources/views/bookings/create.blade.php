@extends('bookings.layout')
@section('title', 'Book a shipment')
@section('content')
<div class="booking-heading"><div><p class="booking-eyebrow">CargoTrace / New booking</p><h1>Book a shipment</h1><p>Choose a route, enter your consignment and review the price before booking.</p></div></div>
@if($rates->isEmpty())
<section class="booking-panel booking-empty"><h2>No routes available for booking</h2><p>An administrator needs to add active booking tariffs. Existing tracking services remain available.</p><a href="{{ route('app') }}" class="button">Tracking workspace</a></section>
@else
<div class="booking-columns">
<form action="{{ route('orders.quote') }}" method="post" class="booking-panel booking-form" id="quote-form">
@csrf
<h2>Route &amp; cargo</h2>
<label for="booking_rate_id">Available route</label>
<select id="booking_rate_id" name="booking_rate_id" required>
    <option value="">Choose a route and service</option>
    @foreach($rates as $rate)<option value="{{ $rate->id }}" @selected(($input['booking_rate_id'] ?? '') == $rate->id)>{{ $rate->origin->city }}, {{ $rate->origin->country }} / {{ $rate->destination->city }}, {{ $rate->destination->country }} · {{ $rate->transport_mode }} · {{ $rate->service === 'Standard test tariff' ? 'Standard' : $rate->service }}</option>@endforeach
</select>
<small>Only listed routes can be booked. Duties, insurance and customs charges are not included.</small>
<label for="cargo">Cargo description</label><input id="cargo" name="cargo" maxlength="255" required value="{{ $input['cargo'] ?? '' }}">
<div class="booking-fields">
    <div><label for="weight_kg">Actual weight (kg)</label><input id="weight_kg" name="weight_kg" type="number" min="0.01" max="1000" step="0.01" required value="{{ $input['weight_kg'] ?? '' }}"></div>
    @foreach(['length_cm' => 'Length (cm)', 'width_cm' => 'Width (cm)', 'height_cm' => 'Height (cm)'] as $name => $label)
    <div><label for="{{ $name }}">{{ $label }}</label><input id="{{ $name }}" name="{{ $name }}" type="number" min="1" max="200" step="1" required value="{{ $input[$name] ?? '' }}"></div>
    @endforeach
</div>
<p class="booking-help">Enter the total weight and outer dimensions of one packed consignment. Billable weight is rounded up to a whole kilogram.</p>
<label class="booking-checkbox"><input name="packing" type="checkbox" value="1" @checked($input['packing'] ?? false)> Add packing service</label>
<h2>Collection &amp; delivery</h2><p class="booking-help">Addresses must belong to the cities in your selected route. Staff will verify serviceability before dispatch.</p>
<div class="booking-fields">
@foreach(['sender_name' => 'Sender name', 'sender_phone' => 'Sender phone', 'recipient_name' => 'Recipient name', 'recipient_phone' => 'Recipient phone'] as $name => $label)
<div><label for="{{ $name }}">{{ $label }}</label><input id="{{ $name }}" name="{{ $name }}" maxlength="{{ str_contains($name, 'phone') ? 30 : 100 }}" required value="{{ $input[$name] ?? '' }}" @if(str_contains($name, 'phone')) type="tel" @endif></div>
@endforeach
</div>
@foreach(['pickup_address' => 'Pickup address', 'delivery_address' => 'Delivery address'] as $name => $label)
<label for="{{ $name }}">{{ $label }}</label><textarea id="{{ $name }}" name="{{ $name }}" maxlength="500" rows="2" required>{{ $input[$name] ?? '' }}</textarea>
@endforeach
<button type="submit" class="button primary">Calculate shipping</button>
</form>
<aside class="booking-panel booking-summary">
<p class="booking-eyebrow">Your estimate</p><h2>Shipping quote</h2>
@if($preview)
    @include('bookings.quote', ['quote' => $preview])
    <p class="booking-help">This quote is valid for 30 minutes. Editing the form requires a new calculation.</p>
    <form action="{{ route('orders.store') }}" method="post" id="confirm-quote">@csrf<input name="quote_token" type="hidden" value="{{ $token }}"><button class="button primary" type="submit">Create order &amp; continue</button></form>
@else
    <p>Your price will appear here after calculation.</p><p class="booking-help">Actual and volumetric weight are compared automatically using the selected tariff.</p>
@endif
</aside>
</div>
@endif
@endsection
