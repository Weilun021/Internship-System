<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Patterns\Opportunity;

use Illuminate\Database\Capsule\Manager as DB;
use SplObserver;
use SplSubject;

class HistoryObserver implements SplObserver
{
    public function update(SplSubject $subject): void
    {
        if (! $subject instanceof OpportunitySubject) {
            return;
        }
        DB::table('opportunity_changes')->insert([
            'internship_opportunity_id' => $subject->opportunity->id,
            'previous_status' => $subject->previousStatus, 'new_status' => $subject->opportunity->status,
            'created_at' => now(),
        ]);
    }
}
