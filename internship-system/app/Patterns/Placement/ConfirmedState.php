<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Patterns\Placement;

use App\Models\InternshipPlacement;
use App\Validation\ValidationException;

class ConfirmedState extends RestrictedState
{
    public function terminate(InternshipPlacement $placement): string
    {
        return 'terminated';
    }

    public function activate(InternshipPlacement $placement): string
    {
        $localDate = now('Asia/Kuala_Lumpur')->toDateString();
        if ($placement->starts_on->toDateString() > $localDate || $placement->ends_on->toDateString() < $localDate) {
            throw ValidationException::withMessages(['placement' => 'Start the placement during its recorded internship period.']);
        }

        return 'active';
    }
}
