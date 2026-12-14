<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class FormRequest extends Request
{
    private array $validatedInput = [];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function resolve(): void
    {
        if (method_exists($this, 'prepareForValidation')) {
            $this->prepareForValidation();
        }
        abort_unless($this->authorize(), 403);
        $this->validatedInput = $this->validate($this->rules(), method_exists($this, 'messages') ? $this->messages() : []);
        if (method_exists($this, 'passedValidation')) {
            $this->passedValidation();
        }
    }

    public function validated(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->validatedInput : Arr::get($this->validatedInput, $key, $default);
    }

    public function safe(): Collection
    {
        return collect($this->validatedInput);
    }
}
