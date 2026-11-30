@extends('bookings.layout')
@section('title', 'Book a shipment')
@section('content')
<div class="booking-heading"><div><p class="booking-eyebrow">CargoTrace / New booking</p><h1>Book a shipment</h1><p>Choose a route, enter your consignment and review the price before booking.</p></div></div>
@if($locations->isEmpty())
<section class="booking-panel booking-empty"><h2>No locations available for booking</h2><p>An administrator needs to add active locations.</p><a href="{{ route('app') }}" class="button">Tracking workspace</a></section>
@else
<div class="booking-columns">
<form action="{{ route('orders.quote') }}" method="post" class="booking-panel booking-form" id="quote-form">
@csrf
<h2>Route &amp; cargo</h2>
<div class="booking-fields">
@foreach(['origin_location_id' => 'Origin', 'destination_location_id' => 'Destination'] as $field => $label)
<div><label for="{{ $field }}">{{ $label }}</label><select id="{{ $field }}" name="{{ $field }}" required><option value="">Choose a location</option>
@foreach($locations->groupBy('country') as $country => $hubs)<optgroup label="{{ $country }}">@foreach($hubs as $hub)<option value="{{ $hub->id }}" @selected(($input[$field] ?? '') == $hub->id)>{{ $hub->city }} · {{ $hub->name }}</option>@endforeach</optgroup>@endforeach
</select></div>
@endforeach
</div>
<label for="transport_mode">Transport mode</label><select id="transport_mode" name="transport_mode" required><option value="">Choose a mode</option>@foreach(['AIR' => 'Air freight', 'SEA' => 'Sea freight', 'LAND' => 'Land freight'] as $mode => $label)<option value="{{ $mode }}" @selected(($input['transport_mode'] ?? '') === $mode)>{{ $label }}</option>@endforeach</select>
<small>Choose ports at both ends for sea freight. Land estimates are within one country. Pricing is an estimate in IDR; staff confirm serviceability. Duties, insurance and customs charges are excluded.</small>
<label for="cargo">Cargo description</label><input id="cargo" name="cargo" maxlength="255" required value="{{ $input['cargo'] ?? '' }}">
<div class="booking-fields">
    <div><label for="weight_kg">Actual weight (kg)</label><input id="weight_kg" name="weight_kg" type="number" min="0.01" max="1000" step="0.01" required value="{{ $input['weight_kg'] ?? '' }}"></div>
    @foreach(['length_cm' => 'Length (cm)', 'width_cm' => 'Width (cm)', 'height_cm' => 'Height (cm)'] as $name => $label)
    <div><label for="{{ $name }}">{{ $label }}</label><input id="{{ $name }}" name="{{ $name }}" type="number" min="1" max="200" step="1" required value="{{ $input[$name] ?? '' }}"></div>
    @endforeach
</div>
<p class="booking-help">Enter the total weight and outer dimensions of one packed consignment. Billable weight is rounded up to a whole kilogram.</p>
<label class="booking-checkbox"><input name="packing" type="checkbox" value="1" @checked($input['packing'] ?? false)> Add packing service</label>
<h2>Collection &amp; delivery</h2><p class="booking-help">Addresses must belong to the selected origin and destination cities. Staff will verify serviceability before dispatch.</p>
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
    <p>Your price will appear here after calculation.</p><p class="booking-help">Actual and volumetric weight are compared automatically.</p>
@endif
</aside>
</div>
@endif
@endsection
