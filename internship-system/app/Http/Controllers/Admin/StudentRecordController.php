<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Services\Auth\StudentRecordService;
use App\Support\PasswordRules;
use App\Support\WorkflowRules;

class StudentRecordController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        return view('admin.student-records.index', ['preview' => $request->session()->get('student_import.rows', [])]);
    }

    public function store(Request $request, StudentRecordService $service)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        $data = $request->validate(array_diff_key($service->rules(), array_flip(['phone_number', 'faculty', 'branch']))
            + ['password' => PasswordRules::confirmed(), 'phone_number' => ['prohibited'], 'faculty' => ['prohibited'], 'branch' => ['prohibited']]);
        $service->create($request->user(), $data);

        return back()->with('status', 'Student created. Share the initial password privately.');
    }

    public function preview(Request $request, StudentRecordService $service)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        $request->validate(['document' => ['required', 'file', 'max:512', 'mimes:csv,txt']]);
        $rows = $service->preview($request->file('document')->getRealPath());
        $request->session()->put('student_import', ['rows' => $rows, 'created' => now()->timestamp, 'admin_id' => $request->user()->id]);

        return back();
    }

    public function import(Request $request, StudentRecordService $service)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        $preview = $request->session()->get('student_import');
        WorkflowRules::check(is_array($preview) && ($preview['admin_id'] ?? null) === $request->user()->id
            && ($preview['created'] ?? 0) > now()->subMinutes(10)->timestamp, 'Preview the CSV again before importing.');
        $service->import($request->user(), $preview['rows']);
        $request->session()->forget('student_import');

        return back()->with('status', 'Students imported. Password setup uses verified email recovery after SMTP is configured.');
    }
}
