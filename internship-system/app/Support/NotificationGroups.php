<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

final class NotificationGroups
{
    public const GROUPS = [
        ['Choose an interview time', 'Interview scheduled', 'Interview rescheduled', 'Interview details updated', 'Interview cancelled'],
        ['Offer sent', 'Offer response deadline updated', 'Offer deadline extended', 'Student accepted', 'Student declined'],
        ['Application submitted', 'Application rejected', 'Company rejected'],
        ['Placement request submitted', 'Placement ready for confirmation', 'Supervisor rejected', 'Supervisor changes requested', 'Placement confirmed'],
        ['Supervisor report submission alert', 'Report message received'],
        ['Report awaiting academic review', 'Logbook awaiting academic review', 'Report corrections requested', 'Logbook corrections requested', 'Report review updated', 'Logbook review updated'],
        ['Academic work assigned', 'Report assignment updated'],
        ['Company verification submitted', 'Company verification approved', 'Company verification needs changes', 'Company verification updated'],
        ['New support request', 'Support request updated'],
    ];

    public static function titles(string $title): array
    {
        foreach (self::GROUPS as $group) {
            if (in_array($title, $group, true)) return $group;
        }
        return [$title];
    }
}
