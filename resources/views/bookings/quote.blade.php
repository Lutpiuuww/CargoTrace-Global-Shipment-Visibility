<p class="booking-route">{{ $quote['route'] }}</p><p class="booking-help">@if(isset($quote['direction'])){{ str_replace('_', ' ', $quote['direction']) }} · @endif{{ $quote['mode'] }} · {{ $quote['service'] === 'Standard test tariff' ? 'Standard' : $quote['service'] }}</p>
@if($quote['customs_required'] ?? false)<p class="booking-help">Cross-border shipment: export and import documents, customs review, duties and restrictions may apply. Staff must confirm the route before dispatch.</p>@endif
<dl class="booking-breakdown">
    <div><dt>Volumetric weight</dt><dd>{{ number_format($quote['volumetric_kg'], 2) }} kg</dd></div>
    <div><dt>Billable weight</dt><dd>{{ $quote['billable_kg'] }} kg</dd></div>
    <div><dt>Base charge</dt><dd>IDR {{ number_format($quote['base_idr']) }}</dd></div>
    <div><dt>Weight charge</dt><dd>IDR {{ number_format($quote['billable_kg'] * $quote['per_kg_idr']) }}</dd></div>
    <div><dt>Packing</dt><dd>IDR {{ number_format($quote['packing_idr']) }}</dd></div>
    <div class="booking-total"><dt>Total</dt><dd>IDR {{ number_format($quote['total_idr']) }}</dd></div>
</dl>
<p class="booking-help">Volumetric kg = length × width × height (cm) / {{ $quote['divisor'] }}. Excludes duties, insurance and customs charges.</p>
