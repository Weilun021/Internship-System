<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

class JsonResponse extends \Symfony\Component\HttpFoundation\JsonResponse
{
    public function header(string $name, string $value): static
    {
        $this->headers->set($name, $value);

        return $this;
    }
}
