<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Patterns\Placement;

use App\Models\InternshipPlacement;

class PlacementContext
{
    private PlacementState $state;

    public function __construct(private InternshipPlacement $placement)
    {
        $states = [
            'confirmed' => ConfirmedState::class,
            'active' => ActiveState::class,
            'completed' => CompletedState::class,
            'terminated' => TerminatedState::class,
        ];
        $this->state = new ($states[$placement->lifecycle_status]);
    }

    public function activate(): void
    {
        $this->placement->lifecycle_status = $this->state->activate($this->placement);
        $this->placement->save();
        $this->state = new ActiveState;
    }

    public function complete(): void
    {
        $this->placement->lifecycle_status = $this->state->complete($this->placement);
        $this->placement->save();
        $this->state = new CompletedState;
    }

    public function assertCanSubmit(): void
    {
        $this->state->assertCanSubmit();
    }

    public function terminate(): void
    {
        $this->placement->lifecycle_status = $this->state->terminate($this->placement);
        $this->placement->save();
        $this->state = new TerminatedState;
    }
}
