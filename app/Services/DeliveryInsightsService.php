<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DeliveryInsightsService
{
    public function forUser(User $user, int $days): array
    {
        $end = CarbonImmutable::now('UTC');
        $start = $end->startOfDay()->subDays($days - 1);
        $previousStart = $start->subDays($days);
        $deliveries = TrackingEvent::query()->select('shipment_id', DB::raw('MAX(occurred_at) as delivered_at'))
            ->where('event_type', 'DELIVERED')->groupBy('shipment_id');
        $base = Shipment::query()->joinSub($deliveries, 'deliveries', 'deliveries.shipment_id', '=', 'shipments.id')
            ->where('shipments.status', 'DELIVERED');
        if ($user->role === UserRole::CUSTOMER) {
            $base->where('shipments.customer_id', $user->id);
        }
        $current = (clone $base)->whereBetween('deliveries.delivered_at', [$start, $end]);
        $previous = (clone $base)->where('deliveries.delivered_at', '>=', $previousStart)->where('deliveries.delivered_at', '<', $start);
        $aggregate = static function ($query): array {
            $row = $query->selectRaw('COUNT(*) as delivered, SUM(CASE WHEN deliveries.delivered_at <= shipments.expected_arrival_at THEN 1 ELSE 0 END) as on_time')->first();
            $total = (int) $row->delivered;
            $onTime = (int) $row->on_time;
            return ['delivered' => $total, 'on_time' => $onTime, 'late' => $total - $onTime, 'rate' => $total ? round($onTime / $total * 100, 1) : null];
        };
        $nowStats = $aggregate(clone $current);
        $beforeStats = $aggregate(clone $previous);
        $groups = (clone $current)->selectRaw('DATE(deliveries.delivered_at) as day, COUNT(*) as delivered, SUM(CASE WHEN deliveries.delivered_at <= shipments.expected_arrival_at THEN 1 ELSE 0 END) as on_time')
            ->groupByRaw('DATE(deliveries.delivered_at)')->get()->keyBy('day');
        $daily = [];
        for ($date = $start; $date->lessThanOrEqualTo($end); $date = $date->addDay()) {
            $row = $groups->get($date->toDateString());
            $daily[] = ['date' => $date->toDateString(), 'delivered' => (int) ($row?->delivered ?? 0), 'on_time' => (int) ($row?->on_time ?? 0)];
        }
        $records = (clone $current)->orderByDesc('deliveries.delivered_at')->limit(100)->get([
            'shipments.id', 'shipments.shipment_number', 'shipments.expected_arrival_at', 'deliveries.delivered_at',
        ])->map(fn ($shipment) => [
            'id' => $shipment->id, 'number' => $shipment->shipment_number,
            'delivered_at' => CarbonImmutable::parse($shipment->delivered_at, 'UTC')->toISOString(),
            'scheduled_at' => $shipment->expected_arrival_at?->toISOString(),
            'on_time' => CarbonImmutable::parse($shipment->delivered_at, 'UTC')->lessThanOrEqualTo($shipment->expected_arrival_at),
        ]);

        return ['period' => ['days' => $days, 'start' => $start->toISOString(), 'end' => $end->toISOString(), 'timezone' => 'UTC'],
            'current' => $nowStats, 'previous' => $beforeStats,
            'delta_points' => $nowStats['rate'] !== null && $beforeStats['rate'] !== null ? round($nowStats['rate'] - $beforeStats['rate'], 1) : null,
            'daily' => $daily, 'records' => $records, 'records_limit' => 100];
    }
}
