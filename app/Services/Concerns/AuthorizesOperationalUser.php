<?php

namespace App\Services\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

trait AuthorizesOperationalUser
{
    protected function authorizeOperationalUser(User $actor): void
    {
        if (! $actor->is_active || ! in_array($actor->role, [UserRole::ADMINISTRATOR, UserRole::LOGISTICS_OPERATOR], true)) {
            throw new AuthorizationException('Only active administrators and logistics operators may perform this action.');
        }
    }
}
