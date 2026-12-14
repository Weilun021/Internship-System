<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function view(User $user, SupportTicket $ticket): bool
    {
        return $user->role === UserRole::Admin || $ticket->user_id === $user->id;
    }
}
