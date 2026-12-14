<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Auth;

use App\Core\Auth;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\CandidateProfile;
use App\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $request->session()->forget(['verification', 'password_reset', 'password_change']);
        if ($request->user()->needsSupervisorProfile()) {
            return redirect()->route('profile.form');
        }
        if ($request->user()->role === UserRole::Student && ! CandidateProfile::complete($request->user())) {
            return redirect()->route('profile.form');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
