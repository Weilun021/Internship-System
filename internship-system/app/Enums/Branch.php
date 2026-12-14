<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Enums;

enum Branch: string
{
    case KualaLumpur = 'kuala_lumpur';
    case Penang = 'penang';
    case Perak = 'perak';
    case Johor = 'johor';
    case Pahang = 'pahang';
    case Sabah = 'sabah';

    public function label(): string
    {
        return match ($this) {
            self::KualaLumpur => 'Kuala Lumpur Main Campus',
            self::Penang => 'Penang Branch Campus',
            self::Perak => 'Perak Branch Campus',
            self::Johor => 'Johor Branch Campus',
            self::Pahang => 'Pahang Branch Campus',
            self::Sabah => 'Sabah Branch Campus',
        };
    }
}
