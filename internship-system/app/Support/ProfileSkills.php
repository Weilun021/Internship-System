<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Support;

use App\Validation\ValidationException;
use Illuminate\Support\Str;

class ProfileSkills
{
    public static function items(?string $text): array
    {
        $items = [];
        foreach (preg_split('/[,\r\n]+/u', $text ?? '') ?: [] as $item) {
            $item = trim($item);
            if ($item !== '' && ! array_key_exists(Str::lower($item), $items)) {
                $items[Str::lower($item)] = $item;
            }
        }

        return array_values($items);
    }

    public static function normalise(?string $text): string
    {
        $items = self::items($text);
        if (count($items) > 20 || collect($items)->contains(fn ($item) => Str::length($item) > 80
            || preg_match('/[\x00-\x1F\x7F]/u', $item))) {
            throw ValidationException::withMessages(['skills' => 'Add up to 20 skills, with at most 80 characters per skill.']);
        }

        return implode("\n", $items);
    }
}
