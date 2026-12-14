<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

namespace App\Http\Requests\Support;

use App\Enums\UserRole;
use App\Http\FormRequest;

class SupportRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('support.store')) {
            return in_array($this->user()->role, [UserRole::Student, UserRole::Supervisor, UserRole::Company], true);
        }

        return in_array($this->user()->role, [UserRole::Student, UserRole::Supervisor, UserRole::Company, UserRole::Admin], true);
    }

    public function rules(): array
    {
        if ($this->route()->getName() === 'support.store') {
            return ['category' => ['required', 'in:Account correction,Application,Interview,Documents,Other'],
                'subject' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:4000'],
                'attachments' => ['nullable', 'array', 'list', 'max:3'],
                'attachments.*' => ['required', 'file', 'extensions:pdf,docx', 'mimes:pdf,docx', 'max:10240'],
                'attachment' => ['nullable', 'file', 'extensions:pdf,docx', 'mimes:pdf,docx', 'max:10240'],
                'attachment_path' => ['prohibited'], 'attachment_name' => ['prohibited'],
                'user_id' => ['prohibited'], 'status' => ['prohibited']];
        }

        return ['body' => ['nullable', 'string', 'max:4000'], 'status' => $this->user()->role === UserRole::Admin
            ? ['required', 'in:pending,in_progress,resolved,rejected'] : ['prohibited']];
    }
}

