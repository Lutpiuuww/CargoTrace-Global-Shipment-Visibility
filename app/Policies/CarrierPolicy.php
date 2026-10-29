<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\User;

class CarrierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, Carrier $carrier): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::ADMINISTRATOR;
    }

    public function update(User $user, Carrier $carrier): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Carrier $carrier): bool
    {
        return $this->create($user);
    }
}
