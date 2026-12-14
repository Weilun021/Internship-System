<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Notifications;

use App\Enums\EmailCodePurpose;
use App\Mail\Message as MailMessage;

class EmailVerificationCode
{
    public function __construct(
        #[\SensitiveParameter] public readonly string $code,
        public readonly EmailCodePurpose $purpose,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $action] = match ($this->purpose) {
            EmailCodePurpose::VerifyEmail => ['Verify your email', 'verify your email address'],
            EmailCodePurpose::ResetPassword => ['Your password reset code', 'reset your password'],
            EmailCodePurpose::ChangePassword => ['Confirm your password change', 'change your password'],
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Enter this code to '.$action.':')
            ->line($this->code)
            ->line('This code expires in 10 minutes and can be used once.')
            ->line('If you did not request this code, you can ignore this email.');
    }
}
