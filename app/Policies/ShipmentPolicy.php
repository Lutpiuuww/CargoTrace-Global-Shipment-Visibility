<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, [
            UserRole::ADMINISTRATOR,
            UserRole::LOGISTICS_OPERATOR,
            UserRole::CUSTOMER,
        ], true);
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->is_active && match ($user->role) {
            UserRole::ADMINISTRATOR, UserRole::LOGISTICS_OPERATOR => true,
            UserRole::CUSTOMER => (int) $shipment->customer_id === (int) $user->getKey(),
        };
    }

    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, [UserRole::ADMINISTRATOR, UserRole::LOGISTICS_OPERATOR], true);
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->is_active && $user->role === UserRole::ADMINISTRATOR;
    }
}
