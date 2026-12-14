<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Services\Auth\PasswordResetService;
use App\Support\PasswordRules;
use App\View\View;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendCode(Request $request, PasswordResetService $reset): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        $email = Str::lower(trim($validated['email']));
        $request->session()->forget('password_reset');
        $request->session()->put('password_reset.email', $email);
        $reset->sendCode($email);

        return redirect()->route('password.code')
            ->with('status', 'If an active account matches those details, a verification code will be sent to its registered email.');
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('password_reset.email');

        return is_string($email)
            ? view('auth.verify-reset-code', ['email' => $email])
            : redirect()->route('password.request');
    }

    public function resend(Request $request, PasswordResetService $reset): RedirectResponse
    {
        $email = $request->session()->get('password_reset.email');
        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        $request->session()->forget('password_reset.grant');
        $reset->sendCode($email);

        return redirect()->route('password.code')
            ->with('status', 'Code requested. Allow 60 seconds between requests; up to 5 codes per hour.');
    }

    public function verifyCode(Request $request, PasswordResetService $reset): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);
        $email = $request->session()->get('password_reset.email');
        $grant = is_string($email) ? $reset->verifyCode($email, $validated['code']) : null;

        if ($grant === null) {
            return back()->withErrors(['code' => 'The code is incorrect, expired, or has reached its attempt limit. Request a new code.']);
        }

        $request->session()->regenerate();
        $request->session()->put('password_reset.grant', $grant);

        return redirect()->route('password.reset');
    }

    public function resetForm(Request $request): View|RedirectResponse
    {
        return $this->hasGrant($request)
            ? view('auth.reset-password')
            : redirect()->route('password.request')
                ->withErrors(['email' => 'Verify a new email code before resetting your password.']);
    }

    public function reset(Request $request, PasswordResetService $reset): RedirectResponse
    {
        if (! $this->hasGrant($request)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Verify a new email code before resetting your password.']);
        }

        $validated = $request->validate([
            'password' => PasswordRules::confirmed(),
            'email' => ['prohibited'],
            'token' => ['prohibited'],
        ]);

        if (! $reset->reset($request->session()->get('password_reset.grant'), $validated['password'])) {
            $request->session()->forget('password_reset');

            return redirect()->route('password.request')
                ->withErrors(['email' => 'This reset session has expired. Request a new code.']);
        }

        $request->session()->forget('password_reset');
        $request->session()->regenerate();

        return redirect()->route('login')
            ->with('status', 'Your password has been reset. Sign in with your new password.');
    }

    private function hasGrant(Request $request): bool
    {
        $grant = $request->session()->get('password_reset.grant');

        return is_array($grant)
            && isset($grant['email'], $grant['token'], $grant['verified_at'])
            && $grant['verified_at'] > now()->subMinutes(10)->timestamp;
    }
}
