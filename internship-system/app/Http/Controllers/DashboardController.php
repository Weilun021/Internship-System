<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Http\Controllers;

use App\Http\RedirectResponse;
use App\Http\Request;
use App\Services\Reporting\DashboardService;
use App\View\View;

class DashboardController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        return redirect()->route('workspace.'.$request->user()->role->value);
    }

    public function __invoke(Request $request, DashboardService $dashboards): View
    {
        $user = $request->user();

        return view('dashboards.'.$user->role->value, [
            'user' => $user,
            ...$dashboards->dataFor($user),
        ]);
    }
}
