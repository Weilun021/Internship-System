<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Support;

use App\Models\User;
use App\Validation\Rule;
use App\Validation\ValidationException;
use App\Validation\Validator;

class CandidateProfile
{
    public const FIELDS = [
        'cgpa' => 'CGPA',
        'preferred_positions' => 'Preferred job positions',
        'available_from' => 'Internship start date',
        'available_until' => 'Internship end date',
    ];

    private const LINK_FIELDS = ['portfolio_url', 'github_url', 'linkedin_url'];

    public static function rules(User $user, bool $required = false): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            'cgpa' => [$presence, 'numeric', 'between:2,4', 'decimal:0,2'],
            'preferred_positions' => ['nullable', 'string', 'max:255'],
            'available_from' => ['prohibited'],
            'available_until' => ['prohibited'],
            'profile_links' => ['nullable', 'string', 'max:6006', function ($field, $value, $fail) {
                try {
                    self::parseLinks($value);
                } catch (ValidationException $error) {
                    $fail($error->errors()['profile_links']);
                }
            }],
            'talent_resume_id' => ['nullable', 'integer', Rule::exists('student_resumes', 'id')->where('user_id', $user->id)],
            'university' => ['prohibited'], 'course' => ['prohibited'], 'preferred_location' => ['prohibited'],
            'portfolio_url' => ['prohibited'], 'github_url' => ['prohibited'], 'linkedin_url' => ['prohibited'],
        ];
    }

    public static function complete(User $user): bool
    {
        if ($user->faculty === null || $user->branch === null || $user->training_session_id === null) {
            return false;
        }
        $data = $user->only(['name', 'email', 'phone_number', 'education', 'skills', ...array_keys(self::FIELDS)]);
        $period = StudentInternshipPeriod::forStudent($user);
        if (! $period) {
            return false;
        }
        $data['available_from'] = $period['start'];
        $data['available_until'] = $period['end'];
        $data['profile_links'] = implode("\n", self::links($user));
        try {
            Validator::make($data, array_diff_key(self::rules($user, true), array_flip(['available_from', 'available_until'])) + [
                'available_from' => ['required', 'date_format:Y-m-d'],
                'available_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:available_from'],
                'name' => ['required', 'string'], 'email' => ['required', 'email'],
                'phone_number' => ['required', PhoneNumber::RULE],
                'education' => ['required', 'string', 'max:2000'], 'skills' => ['required', 'string', 'max:2000'],
            ])->validate();

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    public static function parseLinks(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (! is_string($value)) {
            throw ValidationException::withMessages(['profile_links' => 'Enter one web link per line.']);
        }
        $links = array_values(array_filter(array_map('trim', preg_split('/\R/', $value)), fn ($link) => $link !== ''));
        if (count($links) > 3) {
            throw ValidationException::withMessages(['profile_links' => 'Add up to three links, one per line.']);
        }
        foreach ($links as $link) {
            if (preg_match('/\s+https?:\/\//i', $link)) {
                throw ValidationException::withMessages(['profile_links' => 'Put each profile link on a separate line. Press Enter before adding the next link.']);
            }
            if (strlen($link) > 2000 || ! filter_var($link, FILTER_VALIDATE_URL)
                || ! in_array(strtolower((string) parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                throw ValidationException::withMessages(['profile_links' => 'Use complete links starting with https:// or http://.']);
            }
        }

        return array_values(array_unique($links));
    }

    public static function updates(array $data): array
    {
        if (array_key_exists('profile_links', $data)) {
            $links = self::parseLinks($data['profile_links']);
            foreach (self::LINK_FIELDS as $index => $field) {
                $data[$field] = $links[$index] ?? null;
            }
            unset($data['profile_links']);
        }

        return $data;
    }

    public static function links(User|array $profile): array
    {
        $values = $profile instanceof User ? $profile->only(self::LINK_FIELDS) : $profile;

        return array_values(array_unique(array_filter(
            array_map(fn ($key) => $values[$key] ?? null, self::LINK_FIELDS),
            fn ($link) => is_string($link) && filter_var($link, FILTER_VALIDATE_URL)
                && in_array(strtolower((string) parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true)
        )));
    }

    public static function linkLabel(string $url): string
    {
        $host = strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
        $sites = [
            'linkedin.com' => 'LinkedIn',
            'github.com' => 'GitHub',
            'github.io' => 'GitHub Pages',
            'gitlab.com' => 'GitLab',
            'bitbucket.org' => 'Bitbucket',
            'behance.net' => 'Behance',
            'dribbble.com' => 'Dribbble',
            'stackoverflow.com' => 'Stack Overflow',
            'medium.com' => 'Medium',
            'notion.site' => 'Notion',
        ];
        foreach ($sites as $domain => $label) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return $label;
            }
        }

        return preg_replace('/\Awww\./', '', $host) ?: 'Website';
    }

    public static function snapshot(User $user): array
    {
        $snapshot = $user->only(['name', 'email', 'phone_number', 'skills', 'education', ...array_keys(self::FIELDS), ...self::LINK_FIELDS]);
        $period = StudentInternshipPeriod::forStudent($user);
        $snapshot['available_from'] = $period['start'] ?? null;
        $snapshot['available_until'] = $period['end'] ?? null;

        return $snapshot;
    }
}
