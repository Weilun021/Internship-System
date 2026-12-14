<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Auth;

use App\Enums\CodeDelivery;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Auth\PasswordChangeCodeRequest;
use App\Http\Requests\Auth\PasswordChangeRequest;
use App\Http\Requests\Auth\PasswordChangeVerificationRequest;
use App\Services\Auth\PasswordChangeService;
use App\Support\WorkflowRules;

final class PasswordChangeController extends Controller
{
    public function edit(Request $request, PasswordChangeService $passwords)
    {
        $grant = $request->session()->get('password_change');
        $awaitingCode = $passwords->pending($request->user(), $grant);
        $emailVerified = $passwords->verified($request->user(), $grant);
        if (! $awaitingCode && ! $emailVerified) $request->session()->forget('password_change');

        return view('profile.password', ['awaitingCode' => $awaitingCode, 'emailVerified' => $emailVerified, 'email' => $request->user()->email]);
    }

    public function sendCode(PasswordChangeCodeRequest $request, PasswordChangeService $passwords)
    {
        $request->session()->forget('password_change');
        $result = $passwords->requestCode($request->user());

        return $this->sent($request, $result);
    }

    public function resendCode(Request $request, PasswordChangeService $passwords)
    {
        $grant = $request->session()->get('password_change');
        WorkflowRules::check(is_array($grant), 'Start email verification again to request a new code.', 'code');

        return $this->sent($request, $passwords->resendCode($request->user(), $grant));
    }

    public function verifyCode(PasswordChangeVerificationRequest $request, PasswordChangeService $passwords)
    {
        $proof = $passwords->verifyCode($request->user(), $request->session()->get('password_change'), $request->validated('code'));
        WorkflowRules::check($proof !== null, 'The code is incorrect, expired, or has reached its attempt limit. Request a new code.', 'code');
        $request->session()->put('password_change', $proof);
        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('status', 'Email verified. Enter your current password and choose a new password.');
    }

    public function cancel(Request $request, PasswordChangeService $passwords)
    {
        $passwords->cancel($request->user(), $request->session()->get('password_change'));
        $request->session()->forget('password_change');

        return redirect()->route('profile.edit');
    }

    public function update(PasswordChangeRequest $request, PasswordChangeService $passwords)
    {
        $changed = $passwords->change($request->user(), $request->session()->get('password_change'),
            $request->validated('current_password'), $request->validated('password'), $request->session()->getId());
        WorkflowRules::check($changed, 'Verify your email before changing your password. Your previous verification may have expired.', 'code');
        $request->user()->refresh();
        $request->session()->forget(['password_change', 'password_reset']);
        $request->session()->put('auth_password_hash', $request->user()->password);
        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('status', 'Your password has been changed. Other sessions have been signed out.');
    }

    private function sent(Request $request, array $result)
    {
        $request->session()->forget('password_change');
        if ($result['grant']) $request->session()->put('password_change', $result['grant']);
        if ($result['delivery'] === CodeDelivery::Failed) {
            return redirect()->route('password.edit')->withErrors(['code' => 'Email delivery is unavailable. Your password has not changed. Please try again later.']);
        }

        return redirect()->route('password.edit')->with('status', $result['delivery'] === CodeDelivery::Sent
            ? 'A verification code was sent to '.$request->user()->email.'.'
            : 'Allow 60 seconds between requests; up to 5 codes per hour. Use the latest code if you are waiting for verification.');
    }
}
