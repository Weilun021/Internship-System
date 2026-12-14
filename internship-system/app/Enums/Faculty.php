<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Enums;

enum Faculty: string
{
    case AccountancyFinanceBusiness = 'FAFB';
    case AppliedSciences = 'FOAS';
    case ComputingInformationTechnology = 'FOCS';
    case EngineeringTechnology = 'FOET';
    case BuiltEnvironment = 'FOBE';
    case CommunicationCreativeIndustries = 'FCCI';
    case SocialScienceHumanities = 'FSSH';

    public function label(): string
    {
        return match ($this) {
            self::AccountancyFinanceBusiness => 'Faculty of Accountancy, Finance and Business (FAFB)',
            self::AppliedSciences => 'Faculty of Applied Sciences (FOAS)',
            self::ComputingInformationTechnology => 'Faculty of Computing and Information Technology (FOCS)',
            self::EngineeringTechnology => 'Faculty of Engineering and Technology (FOET)',
            self::BuiltEnvironment => 'Faculty of Built Environment (FOBE)',
            self::CommunicationCreativeIndustries => 'Faculty of Communication and Creative Industries (FCCI)',
            self::SocialScienceHumanities => 'Faculty of Social Science and Humanities (FSSH)',
        };
    }
}
