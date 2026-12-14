<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Company = 'company';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Admin => 'Admin',
            self::Supervisor => 'Supervisor',
            self::Company => 'Company',
        };
    }
}
