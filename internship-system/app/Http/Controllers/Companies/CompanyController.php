<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Controllers\Companies;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Companies\CompanyActionRequest;
use App\Models\Company;
use App\Services\Companies\CompanyManagementService;
use App\Services\Integration\ModuleClient;
use App\Services\Internship\PrivateDocumentService;
use App\Validation\ValidationException;

class CompanyController extends Controller
{
    public function lookup(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:160']]);
        $companies = Company::where('verification_status', 'approved')
            ->whereHas('contact', fn ($query) => $query->where('role', UserRole::Company)->where('status', 'active'))
            ->where('name', 'like', '%'.addcslashes($data['q'], '%_\\').'%')->orderBy('name')->limit(10)->get(['id', 'name', 'address']);

        return response()->json(['companies' => $companies])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request, ModuleClient $client)
    {
        abort_unless(in_array($request->user()->role, [UserRole::Admin, UserRole::Company], true), 403);
        $focus = $request->user()->role === UserRole::Admin
            ? $request->validate(['company' => ['nullable', 'integer', 'min:1']]) : [];
        $summary = null;
        if ($request->user()->role === UserRole::Company) {
            try {
                $summary = $client->get('/api/v1/reporting/company-summary', $request->user(), 'companies');
                if (($summary['companyUserId'] ?? null) !== $request->user()->id) {
                    $summary = null;
                }
            } catch (ValidationException) {
                $summary = null;
            }
        }

        return view('companies.index', [
            'summary' => $summary,
            'companies' => Company::with('contact')->whereHas('contact')->when($request->user()->role === UserRole::Company,
                fn ($q) => $q->where('user_id', $request->user()->id))
                ->when($focus['company'] ?? null, fn ($query, $id) => $query->whereKey($id))->latest()->paginate(15)->withQueryString(),
            'company' => Company::where('user_id', $request->user()->id)->first(),
            'hasRegistrationDocument' => app(CompanyManagementService::class)->hasRegistrationDocument($request->user()->company),
        ]);
    }

    public function save(CompanyActionRequest $request, CompanyManagementService $service)
    {
        $service->save($request->user(), $request->validated());

        return redirect()->route('companies.index')->with('status', 'Company details submitted for verification.');
    }

    public function review(CompanyActionRequest $request, Company $company, CompanyManagementService $service)
    {
        $service->review($request->user(), $company, $request->validated());

        return back()->with('status', 'Company verification recorded.');
    }

    public function document(Request $request, Company $company, PrivateDocumentService $documents)
    {
        abort_unless($request->user()->role === UserRole::Admin
            || ($request->user()->role === UserRole::Company && $company->user_id === $request->user()->id), 403);
        abort_unless($company->user_id !== null && $company->registration_document_path, 404);

        return $documents->respond($request, $company->registration_document_path, $company->user_id,
            $company->registration_document_name ?: 'company-registration.pdf', route('companies.index'));
    }
}
