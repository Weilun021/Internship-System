<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Patterns\Opportunity;

use App\Models\InternshipOpportunity;
use SplObjectStorage;
use SplObserver;
use SplSubject;

class OpportunitySubject implements SplSubject
{
    private SplObjectStorage $observers;

    public function __construct(public readonly InternshipOpportunity $opportunity, public readonly string $previousStatus)
    {
        $this->observers = new SplObjectStorage;
    }

    public function attach(SplObserver $observer): void
    {
        $this->observers[$observer] = null;
    }

    public function detach(SplObserver $observer): void
    {
        unset($this->observers[$observer]);
    }

    public function notify(): void
    {
        foreach ($this->observers as $observer) {
            $observer->update($this);
        }
    }
}
