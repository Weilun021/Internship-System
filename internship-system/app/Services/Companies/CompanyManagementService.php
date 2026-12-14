<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Services\Companies;

use App\Core\Storage;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\RecordChange;
use App\Models\User;
use App\Services\Internship\OpportunityService;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class CompanyManagementService
{
    public function hasRegistrationDocument(?Company $company): bool
    {
        return $company !== null && is_string($company->registration_document_path)
            && preg_match('#\Ainternship-documents/'.$company->user_id.'/[a-f0-9-]{36}\.pdf\z#', $company->registration_document_path) === 1
            && Storage::disk('local')->exists($company->registration_document_path);
    }

    public function save(User $actor, array $data): void
    {
        abort_unless($actor->role === UserRole::Company, 403);
        $path = null;
        try {
            DB::transaction(function () use ($actor, $data, &$path): void {
                User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                $company = Company::firstOrNew(['user_id' => $actor->id]);
                $before = $company->only(['name', 'address', 'industry', 'website', 'description', 'registration_number', 'verification_status']);
                if (isset($data['document'])) {
                    $path = app(PrivateDocumentService::class)->store($data['document'], $actor->id);
                    $company->registration_document_path = $path;
                    $company->registration_document_name = PrivateDocumentService::originalName($data['document'], 'Company registration');
                }
                $company->fill(collect($data)->only(['name', 'address', 'industry', 'website', 'description', 'registration_number'])->all());
                WorkflowRules::check($this->hasRegistrationDocument($company), 'Upload the Company registration PDF before submitting for verification.', 'document');
                $changed = $company->isDirty(['name', 'address', 'industry', 'website', 'description', 'registration_number', 'registration_document_path']);
                if ($changed || $company->verification_status !== 'approved') {
                    $company->fill(['verification_status' => 'pending', 'verified_by' => null, 'verified_at' => null]);
                }
                $company->save();
                if ($company->verification_status === 'pending' && ($changed || ($before['verification_status'] ?? null) !== 'pending')) {
                    $admins = User::where('role', UserRole::Admin)->where('status', AccountStatus::Active)->pluck('id')->all();
                    app(UserAlertService::class)->send($admins, 'Company verification submitted', 'companies.index', $company->id, $actor);
                }
                RecordChange::create(['actor_id' => $actor->id, 'record_type' => 'company', 'record_id' => $company->id,
                    'before_values' => $before, 'after_values' => $company->only(array_keys($before)), 'reason' => 'Company profile update']);
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public function review(User $actor, Company $company, array $data): void
    {
        abort_unless($actor->role === UserRole::Admin, 403);
        DB::transaction(function () use ($actor, $company, $data): void {
            $owner = User::whereKey($company->user_id)->lockForUpdate()->first();
            $company = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            if ($data['verification_status'] === 'approved') {
                WorkflowRules::check($owner && $owner->role === UserRole::Company && $owner->status === AccountStatus::Active,
                    'The Company account must be active before approval.');
                WorkflowRules::check(filled($company->name) && filled($company->address)
                    && preg_match(Company::REGISTRATION_NUMBER_PATTERN, (string) $company->registration_number) === 1,
                    'The Company must provide its name, address and a 12-digit registration number.');
                WorkflowRules::check($this->hasRegistrationDocument($company),
                    'A valid Company registration PDF is required before approval.', 'document');
            }
            $before = $company->only(['verification_status', 'verification_comment']);
            $company->fill($data)->fill(['verified_by' => $actor->id, 'verified_at' => now()])->save();
            if ($company->verification_status === 'approved') {
                app(OpportunityService::class)->publishPending($company);
            }
            RecordChange::create(['actor_id' => $actor->id, 'record_type' => 'company', 'record_id' => $company->id,
                'before_values' => $before, 'after_values' => $data, 'reason' => $data['verification_comment'] ?? null]);
            if ($company->verification_status === 'rejected') {
                app(UserAlertService::class)->send([$company->user_id], 'Company verification needs changes', 'companies.index', $company->id, $actor);
            } elseif ($company->verification_status === 'approved' && $before['verification_status'] !== 'approved') {
                app(UserAlertService::class)->send([$company->user_id], 'Company verification approved', 'companies.index', $company->id, $actor);
            }
        });
    }
}
