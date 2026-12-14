<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Mail;

use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;

final class SmtpTransportFactory
{
    public function make(): EsmtpTransport
    {
        $host = (string) config('mail.host');
        $port = (int) config('mail.port', 587);
        if ($host === '' || $port < 1 || $port > 65535) {
            throw new TransportException('Mail transport is not configured.');
        }
        $local = app()->environment(['local', 'testing']) && in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
        $scheme = config('mail.encryption') === 'smtps' ? 'smtps' : 'smtp';
        $dsn = new Dsn($scheme, $host, (string) config('mail.username'), (string) config('mail.password'), $port,
            ['auto_tls' => ! $local || $scheme === 'smtps', 'require_tls' => ! $local || $scheme === 'smtps']);
        $transport = (new EsmtpTransportFactory)->create($dsn);
        $transport->getStream()->setTimeout(10);

        return $transport;
    }
}
