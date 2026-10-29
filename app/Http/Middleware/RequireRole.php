<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowedRoles = array_map(static fn (string $role) => UserRole::tryFrom($role), $roles);

        if (! $user?->is_active || ! in_array($user->role, $allowedRoles, true)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $next($request);
    }
}

