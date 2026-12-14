<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Models\InternshipApplication;
use App\Models\User;

class RecruitmentToolsService
{
    public function note(User $actor, InternshipApplication $application, array $data): void
    {
        Gate::forUser($actor)->authorize('companyResponse', $application);
        abort(410, 'Private recruitment notes are retired.');
    }

    public function extend(User $actor, InternshipApplication $application, array $data): void
    {
        Gate::forUser($actor)->authorize('companyResponse', $application);
        abort(410, 'Offer response deadlines are retired.');
    }
}
