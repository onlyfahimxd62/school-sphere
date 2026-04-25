<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domains\Identity\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Mobile authentication endpoint. Issues a Sanctum personal access token
 * named after the device fingerprint so users can revoke individual
 * devices from the web UI.
 */
class AuthController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:120'],
            'platform' => ['nullable', 'string', 'max:32'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $key = sprintf('mobile-login:%s|%s', $request->ip(), $data['email']);

        if (RateLimiter::tooManyAttempts($key, 8)) {
            throw ValidationException::withMessages([
                'email' => __('Too many attempts. Please wait a few minutes.'),
            ]);
        }

        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        if (! $user->is_active || $user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => __('This account is not allowed to log in.'),
            ]);
        }

        RateLimiter::clear($key);
        $user->recordSuccessfulLogin($request->ip());

        $token = $user->createToken($data['device_name'], $this->abilitiesFor($user))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->ulid,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'tenant_id' => $user->tenant?->ulid,
                'roles' => $user->getRoleNames(),
                'user_type' => $user->user_type,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->ulid,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar_path,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function abilitiesFor(User $user): array
    {
        if ($user->isSaasUser()) {
            return ['saas:*'];
        }

        return ['tenant:read', 'tenant:write'];
    }
}
