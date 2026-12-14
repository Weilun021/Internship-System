<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Inactive = 'inactive';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
