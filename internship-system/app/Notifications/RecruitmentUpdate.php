<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Notifications;

use App\Mail\Message;

final class RecruitmentUpdate
{
    public function __construct(public int $applicationId, public string $subject) {}

    public function via(object $notifiable): array
    {
        return config('mail.default') === 'smtp' ? ['mail'] : [];
    }

    public function toMail(object $notifiable): Message
    {
        return (new Message)->subject($this->subject)
            ->line($this->subject.'. Sign in to your internship portal to review the details.')
            ->action('View application', route('applications.show', $this->applicationId));
    }
}
