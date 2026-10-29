<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, [UserRole::ADMINISTRATOR, UserRole::LOGISTICS_OPERATOR], true);
    }

    public function view(User $user, ShipmentException $exception): bool
    {
        return $user->is_active && match ($user->role) {
            UserRole::ADMINISTRATOR, UserRole::LOGISTICS_OPERATOR => true,
            UserRole::CUSTOMER => (int) $exception->shipment?->customer_id === (int) $user->getKey(),
        };
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $this->viewAny($user);
    }
}
