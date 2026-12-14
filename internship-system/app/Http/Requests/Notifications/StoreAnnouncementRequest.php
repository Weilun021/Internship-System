<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Requests\Notifications;

use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Models\Announcement;
use App\Support\RecruitmentDates;
use App\Validation\Rule;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'faculty' => ['nullable', Rule::enum(Faculty::class)],
            'branch' => ['nullable', Rule::enum(Branch::class)],
            'expires_at' => ['nullable', 'date_format:Y-m-d\TH:i',
                RecruitmentDates::futureTime('Choose an expiry later than the current Malaysia date and time, or leave it blank for no expiry.')],
        ];
    }
}
