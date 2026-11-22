<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerRegistration
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function create(Request $request): User
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
            'role' => ['prohibited'],
            'is_active' => ['prohibited'],
        ]);

        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'email' => strtolower($data['email']),
                'password' => $data['password'], 'role' => \App\Enums\UserRole::CUSTOMER,
                'is_active' => true,
            ]);
            $this->auditLog->record($user, 'auth.registered', $user, after: ['role' => 'CUSTOMER']);
            return $user;
        });
    }
}
