<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

namespace App\Support;

final class SupportContact
{
    public static function email(): ?string
    {
        return filter_var(trim((string) config('mail.support_address')), FILTER_VALIDATE_EMAIL) ?: null;
    }

    public static function composeUrl(string $subject): ?string
    {
        $address = self::email();

        return $address === null ? null : 'https://mail.google.com/mail/?'.http_build_query([
            'view' => 'cm', 'fs' => '1', 'to' => $address, 'su' => $subject,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
