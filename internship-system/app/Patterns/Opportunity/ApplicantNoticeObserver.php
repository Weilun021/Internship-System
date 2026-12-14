<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Patterns\Opportunity;

use Illuminate\Database\Capsule\Manager as DB;
use SplObserver;
use SplSubject;

class ApplicantNoticeObserver implements SplObserver
{
    public function update(SplSubject $subject): void
    {
        if (! $subject instanceof OpportunitySubject) {
            return;
        }
        foreach ($subject->opportunity->applications()->pluck('student_id') as $studentId) {
            DB::table('internship_notices')->insert([
                'user_id' => $studentId, 'internship_opportunity_id' => $subject->opportunity->id,
                'message' => 'Opportunity status changed to '.str_replace('_', ' ', $subject->opportunity->status).'.',
                'created_at' => now(),
            ]);
        }
    }
}
