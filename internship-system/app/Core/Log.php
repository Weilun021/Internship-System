<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

final class Log
{
    public static function warning(string $message, array $context = []): void
    {
        // Exclude exception messages and traces from logs.
        $safe = array_intersect_key($context, array_flip(['user_id', 'purpose', 'exception_type']));
        file_put_contents(storage_path('logs/application.log'), date('c').' '.$message.' '.json_encode($safe)."\n", FILE_APPEND | LOCK_EX);
    }
}
