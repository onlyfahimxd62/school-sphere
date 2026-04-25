<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domains\Identity\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Handles password-based login for both SaaS super-admin (central host)
 * and tenant users (tenant subdomain). Records every attempt to the
 * `login_attempts` table for audit, throttles by IP+email, and triggers
 * the 2FA challenge when the user has 2FA enabled.
 */
class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * @throws ValidationException
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $remember = (bool) $request->boolean('remember');
        $key = sprintf('login:%s|%s', $request->ip(), $credentials['email']);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            $this->log($credentials['email'], $request, false, 'rate_limited');

            throw ValidationException::withMessages([
                'email' => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => $seconds]),
            ]);
        }

        $user = User::query()
            ->where('email', $credentials['email'])
            ->first();

        if ($user === null || ! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($key, 60);

            if ($user) {
                $user->recordFailedLogin();
            }

            $this->log($credentials['email'], $request, false, 'invalid_credentials', $user?->id);

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        if (! $user->is_active) {
            Auth::logout();
            $this->log($credentials['email'], $request, false, 'inactive', $user->id);

            throw ValidationException::withMessages([
                'email' => __('Your account is disabled. Contact your administrator.'),
            ]);
        }

        if ($user->isLocked()) {
            Auth::logout();
            $this->log($credentials['email'], $request, false, 'locked', $user->id);

            throw ValidationException::withMessages([
                'email' => __('Account is temporarily locked. Try again later.'),
            ]);
        }

        RateLimiter::clear($key);
        $user->recordSuccessfulLogin($request->ip());
        $request->session()->regenerate();
        $this->log($credentials['email'], $request, true, 'success', $user->id);

        if ($this->userRequiresTwoFactor($user)) {
            Auth::logout();
            $request->session()->put('2fa.user_id', $user->id);

            return redirect()->route('2fa.challenge');
        }

        return redirect()->intended($this->landingFor($user));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function userRequiresTwoFactor(User $user): bool
    {
        return DB::table('two_factor_secrets')
            ->where('user_id', $user->id)
            ->where('is_enabled', true)
            ->exists();
    }

    private function landingFor(User $user): string
    {
        if ($user->isSaasUser()) {
            return route('saas.dashboard');
        }

        return route('tenant.dashboard');
    }

    private function log(string $email, Request $request, bool $success, string $reason, ?int $userId = null): void
    {
        DB::table('login_attempts')->insert([
            'tenant_id' => app(\App\Support\Tenancy\TenantContext::class)->tenantId(),
            'user_id' => $userId,
            'email_attempted' => $email,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
            'was_successful' => $success,
            'failure_reason' => $reason,
            'attempted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
