<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Mail;

use App\Models\User;
use App\Notifications\RecruitmentUpdate;
use Illuminate\Database\Capsule\Manager as Database;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class NotificationMailer
{
    public function send(User $user, object $notification): void
    {
        if (! in_array('mail', $notification->via($user), true)) {
            return;
        }
        $message = $notification->toMail($user);
        if ($notification instanceof RecruitmentUpdate) {
            if (config('mail.default') !== 'smtp') {
                return;
            }
            Database::table('jobs')->insert(['queue' => 'native-mail', 'payload' => json_encode([
                'recipient_id' => $user->id, 'subject' => $message->subjectText, 'body' => $message->text(),
            ], JSON_THROW_ON_ERROR), 'attempts' => 0, 'reserved_at' => null,
                'available_at' => time(), 'created_at' => time()]);

            return;
        }
        $this->deliver($user->email, $message->subjectText, $message->text());
    }

    public function deliver(string $recipient, string $subject, string $body): void
    {
        $mode = config('mail.default');
        if ($mode === 'array' && app()->environment('testing')) {
            return;
        }
        if ($mode === 'log') {
            if (! str_ends_with($recipient, '@example.test')) {
                throw new TransportException('Real delivery is not configured.');
            }
            file_put_contents(storage_path('logs/mail-test.log'), json_encode(['to' => $recipient, 'subject' => $subject, 'body' => $body])."\n", FILE_APPEND | LOCK_EX);

            return;
        }
        if ($mode !== 'smtp' || ! config('mail.host') || ! config('mail.from.address')) {
            throw new TransportException('Mail transport is not configured.');
        }
        if (! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
            throw new TransportException('Mail sender is not configured.');
        }
        $transport = app(SmtpTransportFactory::class)->make();
        $email = (new Email)->from(new Address(config('mail.from.address'), config('mail.from.name', 'Internship portal')))
            ->to($recipient)->subject($subject)->text($body);
        (new Mailer($transport))->send($email);
    }
}
