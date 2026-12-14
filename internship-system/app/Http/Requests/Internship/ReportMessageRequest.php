<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;

class ReportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $requirement = $this->route('requirement');
        return $requirement && $this->user()->can('reportConversation', $requirement)
            && (! $this->routeIs('report-messages.alert') || $this->user()->role === UserRole::Supervisor);
    }

    public function rules(): array
    {
        return ['body' => [$this->routeIs('report-messages.store') ? 'required' : 'prohibited', 'string', 'max:2000'],
            'sender_id' => ['prohibited'], 'recipient_id' => ['prohibited'], 'kind' => ['prohibited'],
            'submission_requirement_id' => ['prohibited']];
    }
}
