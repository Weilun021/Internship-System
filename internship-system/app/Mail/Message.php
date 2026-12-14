<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Mail;

final class Message
{
    public string $subjectText = '';

    public string $greetingText = '';

    public array $lines = [];

    public ?array $link = null;

    public function subject(string $text): self
    {
        $this->subjectText = $text;

        return $this;
    }

    public function greeting(string $text): self
    {
        $this->greetingText = $text;

        return $this;
    }

    public function line(string $text): self
    {
        $this->lines[] = $text;

        return $this;
    }

    public function action(string $label, string $url): self
    {
        $this->link = [$label, $url];

        return $this;
    }

    public function text(): string
    {
        return implode("\n\n", array_filter([$this->greetingText, ...$this->lines, $this->link ? implode(': ', $this->link) : '']));
    }
}
