<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SessionController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
            'token_name' => ['sometimes', 'required', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->where('is_active', true)->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'The provided credentials are invalid.', 'code' => 'INVALID_CREDENTIALS'], 401);
        }

        if (isset($credentials['token_name'])) {
            $token = DB::transaction(function () use ($user, $credentials) {
                $token = $user->createToken($credentials['token_name']);
                $this->auditLog->record($user, 'auth.login', $user, after: [
                    'method' => 'token',
                    'token_name' => $credentials['token_name'],
                ]);
                return $token;
            });

            return response()->json([
                'data' => (new UserResource($user))->resolve($request),
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ]);
        }

        if (! $request->hasSession()) {
            return response()->json([
                'message' => 'A token_name is required for stateless API login.',
                'errors' => ['token_name' => ['Provide a token name or authenticate through a stateful first-party request.']],
                'code' => 'VALIDATION_ERROR',
            ], 422);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->auditLog->record($user, 'auth.login', $user, after: ['method' => 'session']);

        return response()->json(['data' => (new UserResource($user))->resolve($request)]);
    }

    public function register(Request $request): JsonResponse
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

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'email' => strtolower($data['email']),
                'password' => $data['password'], 'role' => \App\Enums\UserRole::CUSTOMER,
                'is_active' => true,
            ]);
            $this->auditLog->record($user, 'auth.registered', $user, after: ['role' => 'CUSTOMER']);
            return $user;
        });

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function user(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        $method = $token !== null && method_exists($token, 'delete') ? 'token' : 'session';

        $this->auditLog->record($user, 'auth.logout', $user, before: ['method' => $method]);

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
