<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\BookingRate;
use App\Models\ShipmentOrder;
use App\Models\SimulatedPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private AuditLogService $audit) {}

    public function quote(BookingRate $rate, array $data): array
    {
        if (! $rate->is_active || ! $rate->origin->is_active || ! $rate->destination->is_active) {
            throw ValidationException::withMessages(['booking_rate_id' => 'This route is unavailable. Please choose another route.']);
        }
        $volumetric = round($data['length_cm'] * $data['width_cm'] * $data['height_cm'] / $rate->volumetric_divisor, 4);
        $billable = (int) ceil(max((float) $data['weight_kg'], $volumetric));
        $shipping = $rate->base_idr + $billable * $rate->per_kg_idr;
        $packing = ! empty($data['packing']) ? $rate->packing_idr : 0;

        return ['currency' => 'IDR', 'route' => $rate->origin->city.', '.$rate->origin->country.' / '.$rate->destination->city.', '.$rate->destination->country,
            'origin_id' => $rate->origin_location_id, 'destination_id' => $rate->destination_location_id,
            'mode' => $rate->transport_mode, 'service' => $rate->service, 'base_idr' => $rate->base_idr,
            'per_kg_idr' => $rate->per_kg_idr, 'divisor' => $rate->volumetric_divisor,
            'volumetric_kg' => $volumetric, 'billable_kg' => $billable, 'shipping_idr' => $shipping,
            'packing_idr' => $packing, 'total_idr' => $shipping + $packing];
    }

    public function create(User $customer, string $token, array $data, array $displayedQuote): ShipmentOrder
    {
        abort_unless($customer->role === UserRole::CUSTOMER, 403);
        return DB::transaction(function () use ($customer, $token, $data, $displayedQuote) {
            $rate = BookingRate::lockForUpdate()->findOrFail($data['booking_rate_id']);
            if ($existing = ShipmentOrder::where('quote_token', $token)->first()) {
                abort_unless($existing->customer_id === $customer->id, 404);
                return $existing;
            }
            $quote = $this->quote($rate, $data);
            if (json_encode($quote, JSON_THROW_ON_ERROR) !== json_encode($displayedQuote, JSON_THROW_ON_ERROR)) {
                throw ValidationException::withMessages(['quote' => 'The tariff changed. Please request a new quote before booking.']);
            }
            $order = ShipmentOrder::create(['customer_id' => $customer->id, 'booking_rate_id' => $rate->id,
                'quote_token' => $token, 'number' => 'CT-ORD-'.strtoupper((string) Str::ulid()),
                'details' => $data, 'quote' => $quote, 'total_idr' => $quote['total_idr'],
                'payment_status' => 'PENDING', 'payment_due_at' => now()->addDay()]);
            $this->audit->record($order, 'booking.created', $customer, after: ['total_idr' => $order->total_idr, 'simulated' => true]);
            return $order;
        });
    }

    public function pay(ShipmentOrder $order, User $actor, array $data): void
    {
        abort_unless($actor->role === UserRole::CUSTOMER && $order->customer_id === $actor->id, 403);
        DB::transaction(function () use ($order, $actor, $data) {
            $record = ShipmentOrder::lockForUpdate()->findOrFail($order->id);
            if ($previous = SimulatedPayment::where('idempotency_key', $data['idempotency_key'])->first()) {
                abort_unless($previous->shipment_order_id === $record->id, 409);
                return;
            }
            if ($record->payment_status === 'PAID') return;
            $status = $record->payment_due_at->isPast() ? 'EXPIRED' : $data['outcome'];
            $record->payments()->create(['idempotency_key' => $data['idempotency_key'],
                'method' => $data['method'], 'status' => $status, 'amount_idr' => $record->total_idr]);
            $record->update(['payment_status' => $status, 'paid_at' => $status === 'PAID' ? now() : null]);
            $this->audit->record($record, 'payment.simulated', $actor, after: ['status' => $status, 'total_idr' => $record->total_idr, 'simulated' => true]);
        });
    }

    public function fulfill(ShipmentOrder $order, User $actor, array $data, ShipmentService $shipments): void
    {
        abort_if($actor->role === UserRole::CUSTOMER, 403);
        DB::transaction(function () use ($order, $actor, $data, $shipments) {
            $record = ShipmentOrder::lockForUpdate()->findOrFail($order->id);
            if ($record->shipment_id) return;
            if ($record->payment_status !== 'PAID') {
                throw ValidationException::withMessages(['order' => 'A confirmed payment is required before scheduling.']);
            }
            $quote = $record->quote;
            $details = $record->details;
            $shipment = $shipments->create(['shipment_number' => 'CT-BOOK-'.$record->id,
                'customer_id' => $record->customer_id, 'origin_location_id' => $quote['origin_id'],
                'destination_location_id' => $quote['destination_id'], 'transport_mode' => $quote['mode'],
                'cargo_type' => $details['cargo'], 'weight' => $details['weight_kg'],
                'volume' => round($details['length_cm'] * $details['width_cm'] * $details['height_cm'] / 1000000, 2) ?: null,
                'carrier_id' => $data['carrier_id'], 'expected_departure_at' => $data['expected_departure_at'],
                'expected_arrival_at' => $data['expected_arrival_at'],
                'items' => [['description' => $details['cargo'], 'quantity' => 1, 'unit' => 'consignment']]], $actor);
            $record->update(['shipment_id' => $shipment->id]);
            $this->audit->record($record, 'booking.scheduled', $actor, after: ['shipment_id' => $shipment->id]);
        });
    }
}
