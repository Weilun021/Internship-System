<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Patterns\Placement;

use App\Models\InternshipPlacement;

interface PlacementState
{
    public function activate(InternshipPlacement $placement): string;

    public function complete(InternshipPlacement $placement): string;

    public function assertCanSubmit(): void;

    public function terminate(InternshipPlacement $placement): string;
}
