<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class AssistantContextService
{
    private function accessible(User $user): Builder
    {
        return Shipment::query()->when($user->role === UserRole::CUSTOMER, fn ($query) => $query->where('customer_id', $user->id));
    }

    public function build(User $user, array $input): array
    {
        Gate::authorize('viewAny', Shipment::class);
        $query = $this->accessible($user);
        $references = $this->references($input['message']);
        if (!$references && empty($input['shipment_id'])) {
            foreach (array_reverse($input['history'] ?? []) as $turn) {
                if ($turn['role'] === 'user' && ($references = $this->references($turn['content']))) {
                    break;
                }
            }
        }
        $guideQuestion = (bool) preg_match('/how do I|how to use|help me use|explain how|download|\bPDF\b|what is cargotrace|what does.+mean|apa itu cargotrace|bagaimana cara|cara menggunakan|cara mengunduh|artinya|comment utiliser|wie.+benutz|como.+usar|cómo.+usar|كيفية استخدام|如何使用|使い方/iu', $input['message']);
        $dataQuestion = !$guideQuestion && (bool) preg_match('/shipments?|kiriman|pengiriman|kargo|cargo|status|transit|deliver|terkirim|tiba|delay|terlambat|kendala|exception|expédi|sendung|remessa|envío|شحن|货运|配送/iu', $input['message']);
        $selection = clone $query;
        if ($references) {
            $selection->whereIn('shipment_number', $references);
        } elseif (!empty($input['shipment_id'])) {
            // Scope before lookup so an inaccessible ID never enters the prompt or source list.
            $record = (clone $query)->findOrFail($input['shipment_id']);
            Gate::authorize('view', $record);
            $selection->whereKey($record->id);
        } elseif ($dataQuestion) {
            if (preg_match('/delay|terlambat|retard|verspät|atras/iu', $input['message'])) {
                $selection->whereColumn('eta_at', '>', 'expected_arrival_at');
            } elseif (preg_match('/delivered|terkirim|livré|zugestellt|entregue/iu', $input['message'])) {
                $selection->where('status', 'DELIVERED');
            } elseif (preg_match('/transit|perjalanan|unterwegs|trânsito/iu', $input['message'])) {
                $selection->where('status', 'IN_TRANSIT');
            }
        } else {
            $selection->whereRaw('1 = 0');
        }

        $records = $selection->with([
            'origin:id,name,city,country', 'destination:id,name,city,country', 'carrier:id,name',
            'trackingEvents' => fn ($events) => $events->with('location:id,name,city')->orderByDesc('occurred_at')->orderByDesc('id')->limit(1),
            'exceptions' => fn ($exceptions) => $exceptions->where('status', '!=', 'RESOLVED')->orderByDesc('detected_at')->limit(3),
        ])->orderByDesc('updated_at')->limit(5)->get();
        $counts = ($dataQuestion || $references || !empty($input['shipment_id']))
            ? (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all()
            : [];

        return [
            'context' => [
                'retrieved_at_utc' => now()->utc()->toISOString(),
                'scope' => $user->role === UserRole::CUSTOMER ? 'Only this customer’s accessible shipments' : 'Shipments accessible to logistics staff',
                'status_counts_in_scope' => $counts,
                'requested_reference_unavailable' => (bool) $references && $records->isEmpty(),
                'record_limit' => 5,
                'shipments' => $records->map(function (Shipment $shipment): array {
                    $event = $shipment->trackingEvents->first();
                    return [
                        'number' => $this->displayNumber($shipment->shipment_number),
                        'status' => $shipment->status->value,
                        'transport_mode' => $shipment->transport_mode,
                        'origin' => $shipment->origin?->only(['name', 'city', 'country']),
                        'destination' => $shipment->destination?->only(['name', 'city', 'country']),
                        'carrier' => $shipment->carrier?->name,
                        'vehicle' => $shipment->vehicle_name,
                        'scheduled_arrival_utc' => $shipment->expected_arrival_at?->utc()->toISOString(),
                        'estimated_arrival_utc' => $shipment->eta_at?->utc()->toISOString(),
                        'latest_event' => $event ? [
                            'type' => $event->event_type,
                            'at_utc' => $event->occurred_at?->utc()->toISOString(),
                            'location' => $event->location?->name,
                            'note' => mb_substr((string) $event->description, 0, 350),
                        ] : null,
                        'active_exceptions' => $shipment->exceptions->map(fn ($exception) => [
                            'type' => $exception->type->value, 'severity' => $exception->severity,
                            'status' => $exception->status->value,
                            'note' => mb_substr((string) $exception->description, 0, 350),
                        ])->all(),
                    ];
                })->all(),
            ],
            'sources' => $records->map(fn ($shipment) => [
                'id' => $shipment->id, 'number' => $this->displayNumber($shipment->shipment_number),
                'status' => $shipment->status->value,
            ])->all(),
        ];
    }

    private function references(string $message): array
    {
        preg_match_all('/\bCT-(?:DEMO-)?[A-Z0-9]+(?:-[A-Z0-9]+)*\b/i', $message, $matches);
        $references = [];
        foreach (array_slice(array_unique($matches[0]), 0, 3) as $number) {
            $number = mb_strtoupper($number);
            $references[] = $number;
            $references[] = str_starts_with($number, 'CT-DEMO-') ? str_replace('CT-DEMO-', 'CT-', $number) : preg_replace('/^CT-/', 'CT-DEMO-', $number);
        }
        return array_unique($references);
    }

    private function displayNumber(string $number): string
    {
        return preg_replace('/^CT-DEMO-/i', 'CT-', $number);
    }
}
