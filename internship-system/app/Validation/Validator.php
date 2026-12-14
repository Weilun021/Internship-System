<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Validation;

use App\Http\UploadedFile;
use App\View\Errors;
use Illuminate\Database\Capsule\Manager as Database;
use Illuminate\Support\Arr;

final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules, private array $messages = []) {}

    public static function make(array $data, array $rules, array $messages = []): self
    {
        return new self($data, $rules, $messages);
    }

    public function validate(): array
    {
        $validated = [];
        foreach ($this->rules as $pattern => $rules) {
            $rules = is_array($rules) ? $rules : explode('|', $rules);
            $fields = $this->expand($pattern);
            foreach ($fields as $field) {
                $present = Arr::has($this->data, $field);
                $value = Arr::get($this->data, $field);
                if (in_array('sometimes', $rules, true) && ! $present) {
                    continue;
                }
                foreach ($rules as $rule) {
                    if ($rule === null || $rule === '') {
                        continue;
                    }
                    $name = is_string($rule) ? explode(':', $rule, 2)[0] : ($rule instanceof Rule ? $rule->kind : 'format');
                    if ($rule instanceof \Closure) {
                        if (! blank($value)) {
                            $rule($field, $value, fn ($message) => $this->error($field, $name, $message));
                        }

                        continue;
                    }
                    $required = $this->required($rule);
                    if (blank($value) && $required) {
                        $this->error($field, $name, 'Enter '.str_replace('_', ' ', $field).'.');
                        break;
                    }
                    if (blank($value) && (! $present || in_array('nullable', $rules, true))) {
                        continue;
                    }
                    if (! $this->valid($field, $value, $rule, $rules)) {
                        $this->error($field, $name, $this->failureMessage($field, $rule, $rules));
                        if (in_array('bail', $rules, true)) {
                            break;
                        }
                    }
                }
                if ($present && ! str_contains($pattern, '*')) {
                    Arr::set($validated, $field, $value);
                }
            }
        }
        if ($this->errors) {
            throw ValidationException::withMessages($this->errors);
        }

        return $validated;
    }

    private function error(string $field, string $rule, string $message): void
    {
        $pattern = preg_replace('/\.[0-9]+(?=\.|$)/', '.*', $field);
        $this->errors[$field] ??= $this->messages[$field.'.'.$rule] ?? $this->messages[$pattern.'.'.$rule] ?? $message;
    }

    private function failureMessage(string $field, mixed $rule, array $rules): string
    {
        $label = str_replace('_', ' ', $field);
        if ($rule instanceof PasswordRule) {
            return "Use at least {$rule->minimum} characters with uppercase and lowercase letters, a number and a special character.";
        }
        [$name, $argument] = is_string($rule) ? array_pad(explode(':', $rule, 2), 2, '') : [$rule->kind, ''];
        $numeric = in_array('numeric', $rules, true) || in_array('integer', $rules, true);
        $unit = in_array('array', $rules, true) ? 'items' : (in_array('file', $rules, true) ? 'KB' : 'characters');
        $reference = str_replace('_', ' ', $argument);

        return match ($name) {
            'unique' => $field === 'email' ? 'This email address is already registered. Sign in or use another email address.' : "This {$label} is already in use.",
            'confirmed' => 'The password confirmation does not match the password.',
            'current_password' => 'The current password is incorrect.',
            'email' => 'Enter a valid email address.',
            'url' => "Enter a complete {$label} starting with https:// or http://.",
            'prohibited', 'prohibited_unless', 'prohibits' => "The {$label} cannot be changed in this form.",
            'exists', 'enum', 'in' => "Select an available {$label} from the list.",
            'numeric', 'integer', 'decimal' => "Enter a valid number for {$label}.",
            'min' => $numeric ? "The {$label} must be at least {$argument}." : "The {$label} must contain at least {$argument} {$unit}.",
            'max' => $numeric ? "The {$label} must not exceed {$argument}." : "The {$label} must not exceed {$argument} {$unit}.",
            'between' => "The {$label} must be between ".str_replace(',', ' and ', $argument).($numeric ? '.' : " {$unit}."),
            'after' => "The {$label} must be after the {$reference}.",
            'after_or_equal' => "The {$label} cannot be before the {$reference}.",
            'before' => "The {$label} must be before the {$reference}.",
            'before_or_equal' => "The {$label} cannot be after the {$reference}.",
            'date', 'date_format' => "Enter a valid date".(str_contains($argument, 'H:i') ? ' and time' : '')." for {$label}.",
            'distinct' => "Remove the duplicate {$label}.",
            'file', 'mimes', 'mimetypes', 'extensions' => "Choose an accepted file type for {$label}.",
            default => "Enter a valid {$label}.",
        };
    }

    private function expand(string $pattern): array
    {
        $parts = explode('.', $pattern);
        $paths = [''];
        foreach ($parts as $part) {
            $next = [];
            foreach ($paths as $path) {
                if ($part === '*') {
                    foreach ((array) ($path === '' ? $this->data : Arr::get($this->data, $path, [])) as $key => $_) {
                        $next[] = ltrim($path.'.'.$key, '.');
                    }
                } else {
                    $next[] = ltrim($path.'.'.$part, '.');
                }
            }
            $paths = $next;
        }

        return $paths;
    }

    private function required(mixed $rule): bool
    {
        if (! is_string($rule)) {
            return false;
        }
        [$name, $args] = array_pad(explode(':', $rule, 2), 2, '');
        $args = explode(',', $args);

        return match ($name) {
            'required', 'accepted' => true,
            'required_if' => in_array((string) Arr::get($this->data, $args[0]), array_slice($args, 1), true),
            'required_unless' => ! in_array((string) Arr::get($this->data, $args[0]), array_slice($args, 1), true),
            'required_with' => collect($args)->contains(fn ($key) => filled(Arr::get($this->data, $key))),
            'required_without' => collect($args)->contains(fn ($key) => blank(Arr::get($this->data, $key))),
            'required_without_all' => collect($args)->every(fn ($key) => blank(Arr::get($this->data, $key))),
            default => false,
        };
    }

    private function valid(string $field, mixed $value, mixed $rule, array $rules): bool
    {
        if ($rule instanceof PasswordRule) {
            return $rule->valid($value);
        }
        if ($rule instanceof Rule) {
            return $this->objectRule($field, $value, $rule);
        }
        if (! is_string($rule)) {
            throw new \LogicException('Unsupported validation rule.');
        }
        [$name, $argument] = array_pad(explode(':', $rule, 2), 2, '');
        $arguments = explode(',', $argument);
        $size = $value instanceof UploadedFile ? $value->getSize() / 1024
            : (is_array($value) ? count($value) : (in_array('numeric', $rules, true) || in_array('integer', $rules, true) ? (float) $value : mb_strlen((string) $value)));

        return match ($name) {
            'bail', 'sometimes', 'nullable', 'required', 'required_if', 'required_unless', 'required_with', 'required_without', 'required_without_all' => true,
            'prohibited' => blank($value),
            'prohibits' => blank($value) || collect($arguments)->every(fn ($key) => blank(Arr::get($this->data, $key))),
            'prohibited_unless' => blank($value) || in_array((string) Arr::get($this->data, $arguments[0]), array_slice($arguments, 1), true),
            'string' => is_string($value),
            'integer' => (is_string($value) || is_int($value)) && preg_match('/\\A-?[0-9]+\\z/', (string) $value),
            'numeric' => is_scalar($value) && is_numeric($value),
            'decimal' => (is_string($value) || is_int($value) || is_float($value))
                && preg_match('/\\A-?[0-9]+(?:\\.([0-9]+))?\\z/', (string) $value, $decimalParts)
                && strlen($decimalParts[1] ?? '') >= (int) $arguments[0]
                && strlen($decimalParts[1] ?? '') <= (int) ($arguments[1] ?? $arguments[0]),
            'accepted' => in_array($value, [true, 1, '1', 'yes', 'on', 'true'], true),
            'boolean' => in_array($value, [true, false, 0, 1, '0', '1'], true),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), $argument ? $arguments : ['http', 'https'], true),
            'regex' => is_string($value) && preg_match($argument, $value) === 1,
            'max' => $size <= (float) $argument,
            'min' => $size >= (float) $argument,
            'between' => $size >= (float) $arguments[0] && $size <= (float) $arguments[1],
            'size' => (float) $size === (float) $argument,
            'in' => is_scalar($value) && in_array((string) $value, $arguments, true),
            'ends_with' => is_string($value) && collect($arguments)->contains(fn ($suffix) => str_ends_with($value, $suffix)),
            'current_password' => is_string($value) && auth()->user() && password_verify($value, auth()->user()->password),
            'confirmed' => is_string($value) && hash_equals($value, (string) Arr::get($this->data, $field.'_confirmation', '')),
            'array' => is_array($value) && ($argument === '' || array_diff(array_keys($value), $arguments) === []),
            'list' => is_array($value) && array_is_list($value),
            'distinct' => $this->distinct($field, $value, $argument),
            'date' => is_string($value) && strtotime($value) !== false,
            'date_format' => is_string($value) && ($date = \DateTimeImmutable::createFromFormat('!'.$argument, $value)) && $date->format($argument) === $value,
            'after', 'after_or_equal', 'before', 'before_or_equal' => $this->dateCompare($value, Arr::get($this->data, $argument, $argument), $name),
            'file' => $value instanceof UploadedFile && $value->isValid(),
            'image' => $value instanceof UploadedFile && @getimagesize($value->getPathname()) !== false,
            'extensions' => $value instanceof UploadedFile && in_array(strtolower($value->getClientOriginalExtension()), $arguments, true),
            'mimes' => $this->mime($value, $arguments),
            'mimetypes' => $value instanceof UploadedFile && in_array($value->getMimeType(), $arguments, true),
            'dimensions' => $this->dimensions($value, $arguments),
            'exists', 'unique' => $this->objectRule($field, $value, new Rule($name, $arguments[0], $arguments[1] ?? $field)),
            default => throw new \LogicException('Unsupported validation rule: '.$name),
        };
    }

    private function objectRule(string $field, mixed $value, Rule $rule): bool
    {
        if ($rule->kind === 'enum') {
            return is_scalar($value) && $rule->value::tryFrom($value) !== null;
        }
        if ($rule->kind === 'in') {
            return is_scalar($value) && in_array($value, $rule->value, true);
        }
        if (! is_scalar($value)) {
            return false;
        }
        $query = Database::table($rule->value)->where($rule->column ?? $field, $value);
        foreach ($rule->constraints as $constraint) {
            $query->where(...$constraint);
        }
        if ($rule->ignored !== null) {
            $query->where('id', '!=', $rule->ignored);
        }

        return $rule->kind === 'unique' ? ! $query->exists() : $query->exists();
    }

    private function dateCompare(mixed $value, mixed $reference, string $operator): bool
    {
        if (! is_string($value) || ! is_string($reference) || ($a = strtotime($value)) === false || ($b = strtotime($reference)) === false) {
            return false;
        }

        return match ($operator) {
            'after' => $a > $b, 'after_or_equal' => $a >= $b, 'before' => $a < $b, 'before_or_equal' => $a <= $b,
        };
    }

    private function distinct(string $field, mixed $value, string $argument): bool
    {
        $pattern = preg_replace('/(?<=\\.)[0-9]+(?=\\.|$)/', '*', $field);
        $values = array_map(fn ($key) => Arr::get($this->data, $key), $this->expand($pattern));
        if ($argument === 'ignore_case') {
            $values = array_map(fn ($v) => is_string($v) ? mb_strtolower($v) : $v, $values);
        }

        return count($values) === count(array_unique($values, SORT_REGULAR));
    }

    private function mime(mixed $file, array $extensions): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }
        $allowed = ['pdf' => ['application/pdf'], 'docx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp'], 'csv' => ['text/plain', 'text/csv', 'application/csv']];
        foreach ($extensions as $extension) {
            if (in_array($file->getMimeType(), $allowed[$extension] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private function dimensions(mixed $file, array $limits): bool
    {
        $size = $file instanceof UploadedFile ? @getimagesize($file->getPathname()) : false;
        if (! $size) {
            return false;
        }
        foreach ($limits as $limit) {
            [$name, $maximum] = explode('=', $limit, 2);
            if (($name === 'max_width' && $size[0] > (int) $maximum) || ($name === 'max_height' && $size[1] > (int) $maximum)) {
                return false;
            }
        }

        return true;
    }

    public function passes(): bool
    {
        return ! $this->fails();
    }

    public function fails(): bool
    {
        try {
            $this->validate();

            return false;
        } catch (ValidationException) {
            return true;
        }
    }

    public function errors(): Errors
    {
        return new Errors($this->errors);
    }
}
