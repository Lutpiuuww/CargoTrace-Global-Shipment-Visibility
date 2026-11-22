@extends('bookings.layout')
@section('title', 'Booking tariffs')
@section('content')
<div class="booking-heading"><div><p class="booking-eyebrow">CargoTrace / Administration</p><h1>Booking tariffs</h1><p>Manage routes and booking prices.</p></div></div>
<section class="booking-panel">
@forelse($rates as $rate)
<article class="booking-order-row"><div><strong>{{ $rate->origin->city }} / {{ $rate->destination->city }}</strong><p>{{ $rate->origin->name }} / {{ $rate->destination->name }}</p><small>{{ $rate->transport_mode }} · {{ $rate->service === 'Standard test tariff' ? 'Standard' : $rate->service }} · {{ $rate->is_active ? 'Active' : 'Inactive' }}</small></div><div><strong>IDR {{ number_format($rate->base_idr) }} + {{ number_format($rate->per_kg_idr) }} / kg</strong><p>Packing: IDR {{ number_format($rate->packing_idr) }} · Divisor: {{ $rate->volumetric_divisor }}</p></div>
@if(auth()->user()->role === \App\Enums\UserRole::ADMINISTRATOR)<form action="{{ route('orders.tariffs.toggle', $rate) }}" method="post">@csrf<button class="button" type="submit">{{ $rate->is_active ? 'Deactivate' : 'Activate' }}</button></form>@endif</article>
@empty<p>No tariffs configured.</p>@endforelse
{{ $rates->links() }}
</section>
@if(auth()->user()->role === \App\Enums\UserRole::ADMINISTRATOR)
<section class="booking-panel booking-tariff-form"><h2>Add tariff</h2><form action="{{ route('orders.tariffs.store') }}" method="post" class="booking-form">@csrf
<div class="booking-fields">
@foreach(['origin_location_id' => 'Origin hub', 'destination_location_id' => 'Destination hub'] as $name => $label)<div><label for="{{ $name }}">{{ $label }}</label><select id="{{ $name }}" name="{{ $name }}" required><option value="">Choose a hub</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected(old($name) == $location->id)>{{ $location->country }} · {{ $location->city }} · {{ $location->name }}</option>@endforeach</select></div>@endforeach
<div><label for="transport_mode">Transport mode</label><select id="transport_mode" name="transport_mode">@foreach(['AIR', 'SEA', 'LAND'] as $mode)<option @selected(old('transport_mode') === $mode)>{{ $mode }}</option>@endforeach</select></div>
<div><label for="service">Service name</label><input id="service" name="service" maxlength="80" value="{{ old('service', 'Standard') }}" required></div>
@foreach(['base_idr' => ['Base charge (IDR)', 50000, 0, 100000000], 'per_kg_idr' => ['Per kilogram (IDR)', 20000, 1, 1000000], 'packing_idr' => ['Packing charge (IDR)', 25000, 0, 10000000], 'volumetric_divisor' => ['Volumetric divisor', 5000, 1000, 10000]] as $name => [$label, $value, $min, $max])<div><label for="{{ $name }}">{{ $label }}</label><input id="{{ $name }}" name="{{ $name }}" type="number" min="{{ $min }}" max="{{ $max }}" step="1" value="{{ old($name, $value) }}" required></div>@endforeach
</div><button class="button primary" type="submit">Add tariff</button></form></section>
@endif
@endsection
