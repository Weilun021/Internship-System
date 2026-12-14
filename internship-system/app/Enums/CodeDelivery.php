<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Enums;

enum CodeDelivery
{
    case Sent;
    case Limited;
    case Failed;
}
