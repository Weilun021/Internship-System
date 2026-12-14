<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$public = realpath(__DIR__);
$file = realpath(__DIR__.$path);
if ($file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)
    && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['css', 'js', 'mjs', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'ico'], true)) {
    if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mjs') {
        header('Content-Type: text/javascript; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        readfile($file);

        return true;
    }

    return false;
}
require __DIR__.'/index.php';
