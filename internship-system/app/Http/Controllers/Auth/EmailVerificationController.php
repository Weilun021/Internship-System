<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\CodeDelivery;
use App\Enums\EmailCodePurpose;
use App\Http\Controllers\Controller;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Models\User;
use App\Services\Auth\EmailCodeService;
use App\Services\Auth\RegistrationService;
use App\View\View;
use Illuminate\Support\Str;

class EmailVerificationController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.request-verification');
    }

    public function notice(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('verification.email');

        return is_string($email)
            ? view('auth.verify-email', ['email' => $email])
            : redirect()->route('verification.request');
    }

    public function send(Request $request, EmailCodeService $codes): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        $email = Str::lower(trim($validated['email']));
        $request->session()->forget('verification');
        $request->session()->put('verification.email', $email);
        $user = User::where('email', $email)->where('status', AccountStatus::Active)->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            $codes->send($user, EmailCodePurpose::VerifyEmail);
        }

        return redirect()->route('verification.notice')
            ->with('status', 'If this account needs verification, a code will be sent.');
    }

    public function resend(Request $request, EmailCodeService $codes): RedirectResponse
    {
        $email = $request->session()->get('verification.email');
        if (! is_string($email)) {
            return redirect()->route('verification.request');
        }

        $registration = $request->session()->get('verification.registration');
        if (is_string($registration)) {
            app(RegistrationService::class)->resend($registration);

            return back()->with('status', RegistrationService::NOTICE);
        }

        $user = User::where('email', $email)->where('status', AccountStatus::Active)->first();
        $delivery = null;
        if ($user && ! $user->hasVerifiedEmail()) {
            $delivery = $codes->send($user, EmailCodePurpose::VerifyEmail);
        }

        $message = $delivery === CodeDelivery::Failed
            ? 'Email delivery is unavailable. Please try again later.'
            : 'Code requested. Allow 60 seconds between requests; up to 5 codes per hour.';

        return back()->with('status', $message);
    }

    public function verify(Request $request, EmailCodeService $codes): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);
        $registration = $request->session()->get('verification.registration');
        if (is_string($registration)) {
            $completed = app(RegistrationService::class)->finish($registration, $validated['code']);
            if ($completed === null) {
                return back()->withErrors(['code' => 'The code is incorrect, expired, or has reached its attempt limit. Request a new code.']);
            }
            $request->session()->forget('verification');
            $request->session()->regenerate();

            return redirect()->route('login')->with('status', $completed
                ? 'Email verified. Registration complete. You can now sign in.'
                : 'Registration could not be completed with these details. Try signing in, resetting your password or contacting support.');
        }

        $email = $request->session()->get('verification.email');
        $user = is_string($email)
            ? User::where('email', $email)->where('status', AccountStatus::Active)->first()
            : null;

        $verified = $user && ! $user->hasVerifiedEmail()
            && $codes->consume($user, EmailCodePurpose::VerifyEmail, $validated['code'], function (User $account): void {
                if ($account->status === AccountStatus::Active && $account->markEmailAsVerified()) {
                }
            });

        if (! $verified) {
            return back()->withErrors(['code' => 'The code is incorrect, expired, or has reached its attempt limit. Request a new code.']);
        }

        $request->session()->forget('verification');
        $request->session()->regenerate();

        return redirect()->route('login')->with('status', 'Email verified. You can now sign in.');
    }
}
