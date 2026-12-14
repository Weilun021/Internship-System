<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Http\Requests\Assessment;

use App\Enums\UserRole;
use App\Http\FormRequest;

final class ReleaseResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return ['placements' => ['required', 'array', 'min:1', 'max:100'],
            'placements.*' => ['required', 'integer', 'min:1', 'distinct'],
            'released_at' => ['prohibited'], 'student_id' => ['prohibited'], 'score_hundredths' => ['prohibited']];
    }
}
