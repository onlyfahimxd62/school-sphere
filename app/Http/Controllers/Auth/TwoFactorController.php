<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domains\Identity\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

/**
 * Time-based one-time password (TOTP) challenge after successful primary
 * authentication. Recovery codes (single-use, hashed in DB) are accepted
 * as a fallback in case the user lost access to their authenticator app.
 */
class TwoFactorController extends Controller
{
    public function challenge(Request $request): View
    {
        $userId = $request->session()->get('2fa.user_id');

        if (! $userId) {
            abort(403);
        }

        return view('auth.two-factor');
    }

    public function verify(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('2fa.user_id');

        if (! $userId) {
            abort(403);
        }

        $code = (string) $request->input('code', '');
        $code = preg_replace('/\D+/', '', $code) ?? '';

        $user = User::query()->findOrFail($userId);

        $secretRow = DB::table('two_factor_secrets')
            ->where('user_id', $user->id)
            ->where('is_enabled', true)
            ->first();

        if ($secretRow === null) {
            abort(403);
        }

        if ($this->verifyTotp($secretRow->secret, $code) || $this->burnRecoveryCode($secretRow, $code)) {
            Auth::loginUsingId($user->id, true);
            $request->session()->forget('2fa.user_id');
            $request->session()->regenerate();

            DB::table('two_factor_secrets')
                ->where('id', $secretRow->id)
                ->update(['last_used_at' => now()]);

            return redirect()->intended('/');
        }

        throw ValidationException::withMessages([
            'code' => __('Invalid verification code.'),
        ]);
    }

    private function verifyTotp(string $secret, string $code): bool
    {
        if (strlen($code) !== 6) {
            return false;
        }

        return (new Google2FA())->verifyKey($secret, $code, 1);
    }

    private function burnRecoveryCode(object $row, string $candidate): bool
    {
        if ($candidate === '') {
            return false;
        }

        $codes = json_decode((string) $row->recovery_codes, true) ?: [];

        foreach ($codes as $index => $hashed) {
            if (password_verify($candidate, $hashed)) {
                unset($codes[$index]);
                DB::table('two_factor_secrets')
                    ->where('id', $row->id)
                    ->update(['recovery_codes' => json_encode(array_values($codes))]);

                return true;
            }
        }

        return false;
    }
}
