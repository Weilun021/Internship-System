<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Validation;

final class ValidationException extends \RuntimeException
{
    public function __construct(private array $messages)
    {
        parent::__construct('Please check the highlighted fields.');
    }

    public static function withMessages(array $messages): self
    {
        return new self($messages);
    }

    public function errors(): array
    {
        return $this->messages;
    }
}
