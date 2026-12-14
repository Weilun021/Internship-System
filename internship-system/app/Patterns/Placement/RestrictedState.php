<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Patterns\Placement;

use App\Models\InternshipPlacement;
use App\Validation\ValidationException;

abstract class RestrictedState implements PlacementState
{
    public function activate(InternshipPlacement $placement): string
    {
        throw ValidationException::withMessages(['placement' => 'Only a confirmed placement can be started.']);
    }

    public function complete(InternshipPlacement $placement): string
    {
        throw ValidationException::withMessages(['placement' => 'Only an active placement can be completed.']);
    }

    public function assertCanSubmit(): void
    {
        throw ValidationException::withMessages(['placement' => 'Logbooks and reports require an active placement.']);
    }

    public function terminate(InternshipPlacement $placement): string
    {
        throw ValidationException::withMessages(['placement' => 'Only a confirmed or active placement can be ended early.']);
    }
}
