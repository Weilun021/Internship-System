<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Patterns\Placement;

use App\Models\InternshipPlacement;

class ActiveState extends RestrictedState
{
    public function terminate(InternshipPlacement $placement): string
    {
        return 'terminated';
    }

    public function complete(InternshipPlacement $placement): string
    {
        return 'completed';
    }

    public function assertCanSubmit(): void
    {
        // Late revisions remain possible until Admin releases the result and completes the placement.
    }
}
