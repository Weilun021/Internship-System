<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

final class StatusTone
{
    public static function for(string $status): string
    {
        $status = strtolower(trim(str_replace(['_', '-'], ' ', $status)));

        return match ($status) {
            'pending', 'pending verification', 'needs review', 'under review', 'applied', 'in progress',
            'changes requested', 'offer sent', 'offered', 'awaiting review', 'rescheduled', 'pending review',
            'awaiting evaluation', 'corrections requested', 'not submitted', 'not set up', 'upcoming', 'without placement',
            'not finalised', 'finalised, not released', 'past, outcome not recorded' => 'warning',
            'rejected', 'declined', 'offer declined', 'offer expired', 'expired', 'cancelled', 'canceled',
            'terminated', 'suspended', 'missing', 'late', 'ended early', 'recorded missed' => 'danger',
            'approved', 'accepted', 'agreed', 'confirmed', 'resolved', 'active', 'completed', 'shortlisted',
            'scheduled', 'interview scheduled', 'interview completed', 'verified company', 'accepting applications', 'ongoing', 'released' => 'success',
            default => 'neutral',
        };
    }
}
