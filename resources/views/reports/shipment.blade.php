<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Shipment summary</title>
<style>
@page { margin:38px 40px 48px; } body { font-family:DejaVu Sans,sans-serif; font-size:10px; color:#123039; line-height:1.5; }
.logo { width:190px; } .top { border-bottom:2px solid #0e8991; padding-bottom:15px; } h1 { font-size:27px; margin:24px 0 2px; } h2 { font-size:14px; margin:22px 0 9px; }
.muted { color:#52696f; } .summary { background:#edf5f3; padding:15px; margin:16px 0; } .status { color:#0e716d; font-weight:bold; } table { border-collapse:collapse; width:100%; } th { background:#edf5f3; text-align:left; font-size:9px; } td,th { padding:8px; border-bottom:1px solid #d8e4e3; vertical-align:top; overflow-wrap:break-word; } .meta td { width:50%; padding:9px 0; } .label { color:#52696f; font-size:9px; } .event { padding:9px 0; border-bottom:1px solid #e2e9e7; page-break-inside:avoid; } .foot { position:fixed; bottom:-28px; color:#52696f; font-size:8px; } thead { display:table-header-group; }
</style></head><body>
@php($time = fn($value) => $value ? $value->copy()->utc()->format('d M Y, H:i').' UTC' : 'Not recorded')
@php($plannedDate = fn($value) => $value ? $value->copy()->utc()->format('d M Y') : 'Not recorded')
<div class="top"><img class="logo" src="{{ $logo }}" alt="CargoTrace"><p class="muted">SHIPMENT SUMMARY · Generated {{ now()->utc()->format('d M Y, H:i') }} UTC</p></div>
<h1>{{ $shipment->shipment_number }}</h1><p class="status">{{ ucwords(strtolower(str_replace('_', ' ', $shipment->status->value))) }}</p>
<div class="summary"><strong>{{ $shipment->origin->name }}</strong> to <strong>{{ $shipment->destination->name }}</strong><br><span class="muted">{{ $shipment->origin->country }} / {{ $shipment->destination->country }}</span></div>
<table class="meta"><tr><td><span class="label">Carrier</span><br>{{ $shipment->carrier->name }}</td><td><span class="label">Transport mode</span><br>{{ ['AIR'=>'Air freight','SEA'=>'Ocean freight','LAND'=>'Road freight'][$shipment->transport_mode] ?? 'Not recorded' }}</td></tr>
<tr><td><span class="label">Scheduled departure</span><br>{{ $plannedDate($shipment->expected_departure_at) }}</td><td><span class="label">Scheduled arrival</span><br>{{ $plannedDate($shipment->expected_arrival_at) }}</td></tr>
<tr><td><span class="label">Latest estimated arrival</span><br>{{ $plannedDate($shipment->eta_at ?? $shipment->expected_arrival_at) }}</td><td><span class="label">Delay assessment</span><br>{{ $delay['is_delayed'] ? 'Delayed · '.$delay['severity'] : 'On schedule' }}</td></tr>
<tr><td><span class="label">Cargo type</span><br>{{ $shipment->cargo_type }}</td><td><span class="label">Weight / volume</span><br>{{ $shipment->weight ?? '—' }} kg / {{ $shipment->volume ?? '—' }} m³</td></tr></table>
<h2>Cargo manifest</h2><table><thead><tr><th>Description</th><th>Quantity</th><th>SKU</th><th>Declared value (IDR)</th></tr></thead><tbody>
@forelse($shipment->items as $item)<tr><td>{{ $item->description }}</td><td>{{ $item->quantity }} {{ $item->unit }}</td><td>{{ $item->sku ?? '—' }}</td><td>{{ $item->declared_value !== null ? number_format((float)$item->declared_value, 2) : '—' }}</td></tr>@empty<tr><td colspan="4">No cargo items recorded.</td></tr>@endforelse
</tbody></table><p><strong>Total declared value: IDR {{ number_format((float)$shipment->items->sum('declared_value'), 2) }}</strong></p>
<h2>Recorded journey</h2>@forelse($shipment->trackingEvents as $event)<div class="event"><strong>{{ ucwords(strtolower(str_replace('_',' ',$event->event_type))) }}</strong> · {{ $time($event->occurred_at) }}<br>{{ $event->location?->name ?? 'Location not recorded' }}<br><span class="muted">{{ $event->description }}</span></div>@empty<p>No tracking events recorded.</p>@endforelse
<h2>Exceptions</h2>@forelse($shipment->exceptions as $exception)<div class="event"><strong>{{ str_replace('_',' ',$exception->type->value) }}</strong> · {{ $exception->severity }} · {{ $exception->status->value }}<br>{{ $exception->description }}<br><span class="muted">Detected {{ $time($exception->detected_at) }}</span></div>@empty<p>No exceptions recorded.</p>@endforelse
<div class="foot">CargoTrace · Recorded shipment information. Estimates may change. This summary is not proof of delivery or an invoice.</div>
</body></html>
