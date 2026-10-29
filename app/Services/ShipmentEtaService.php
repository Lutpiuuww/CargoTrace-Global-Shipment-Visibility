<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\CarbonInterface;

class ShipmentEtaService
{
    public function __construct(private readonly DelaySettingsService $settings) {}
    /** @return array{is_delayed: bool, delay_hours: ?float, severity: ?string} */
    public function assess(Shipment $shipment): array
    {
        $eta = $shipment->eta_at;
        $expectedArrival = $shipment->expected_arrival_at;

        if ($eta === null || $expectedArrival === null || $eta->lessThanOrEqualTo($expectedArrival)) {
            return ['is_delayed' => false, 'delay_hours' => null, 'severity' => null];
        }

        return $this->assessTimes($expectedArrival, $eta);
    }

    /** @return array{is_delayed: bool, delay_hours: ?float, severity: ?string} */
    public function assessTimes(CarbonInterface $expectedArrival, CarbonInterface $eta): array
    {
        if ($eta->lessThanOrEqualTo($expectedArrival)) {
            return ['is_delayed' => false, 'delay_hours' => null, 'severity' => null];
        }

        $delayHours = $expectedArrival->diffInSeconds($eta) / 3600;
        $thresholds = $this->settings->thresholds();
        $lowMax = $thresholds['low_max_hours'];
        $mediumMax = $thresholds['medium_max_hours'];
        $severity = $delayHours <= $lowMax ? 'LOW' : ($delayHours <= $mediumMax ? 'MEDIUM' : 'HIGH');

        return ['is_delayed' => true, 'delay_hours' => round($delayHours, 2), 'severity' => $severity];
    }
}
