<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;

class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, UserRole::cases(), true);
    }

    public function view(User $user, Location $location): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::ADMINISTRATOR;
    }

    public function update(User $user, Location $location): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Location $location): bool
    {
        return $this->create($user);
    }
}
