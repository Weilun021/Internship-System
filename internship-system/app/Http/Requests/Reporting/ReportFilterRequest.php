<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Http\Requests\Reporting;

use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;
use App\Services\Reporting\StaffReportCatalogue;

class ReportFilterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (StaffReportCatalogue::types($this->user())) {
            $original = $this->input('type');
            $type = StaffReportCatalogue::resolve($this->user(), $original);
            $this->merge(['type' => $type]);
            if ($original !== null && $original !== $type) $this->merge(['status' => null]);
        }
    }

    public static function statusOptions(): array
    {
        return [
            'applications' => ['pending' => 'Pending', 'shortlisted' => 'Shortlisted', 'accepted' => 'Accepted', 'rejected' => 'Rejected'],
            'placements' => ['confirmed' => 'Confirmed', 'active' => 'Active', 'completed' => 'Completed', 'terminated' => 'Ended early'],
            'progress' => [
                'missing' => 'Missing', 'upcoming' => 'Upcoming', 'late' => 'Late', 'on_time' => 'On time',
                'draft' => 'Draft', 'submitted' => 'Submitted', 'approved' => 'Approved',
                'changes_requested' => 'Changes requested', 'not_submitted' => 'Not submitted', 'unscheduled' => 'Not scheduled',
            ],
            'evaluations' => ['draft' => 'Draft', 'submitted' => 'Submitted'],
            'opportunities' => ['needs_review' => 'Needs review', 'open' => 'Open', 'closed' => 'Closed'],
        ];
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $staff = in_array($this->user()->role, [UserRole::Admin, UserRole::Supervisor], true);
        $type = $this->input('type') ?? ($staff ? array_key_first(StaffReportCatalogue::types($this->user())) : 'placements');
        $options = self::statusOptions();
        $statuses = $staff && is_string($type) ? StaffReportCatalogue::statuses($type)
            : (is_string($type) && isset($options[$type]) ? $options[$type] : $options['placements']);

        $rules = [
            'type' => ['nullable', Rule::in($staff ? array_keys(StaffReportCatalogue::types($this->user())) : ['applications', 'placements', 'progress', 'evaluations', 'opportunities'])],
            'session' => ['nullable', 'integer', 'min:1'],
            'company' => ['nullable', 'integer', 'min:1'],
            'faculty' => ['nullable', Rule::enum(Faculty::class)],
            'branch' => ['nullable', Rule::enum(Branch::class)],
            'status' => ['nullable', 'string', Rule::in(array_keys($statuses))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'download' => ['nullable', Rule::in(['csv'])],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
            'detail_page' => ['nullable', 'integer', 'between:1,1000000'],
            'q' => ['nullable', 'string', 'max:120'],
            'supervisor' => $this->user()->role === UserRole::Admin ? ['nullable', 'integer', 'min:1'] : ['prohibited'],
            'kind' => ['nullable', Rule::in(['logbook', 'report'])],
            'benchmark' => ['nullable', 'numeric', 'between:0,100'],
        ];
        if ($staff) {
            unset($rules['branch']);
            if ($type !== 'weekly_submissions') unset($rules['kind']);
            if ($type !== 'internship_completion') unset($rules['benchmark']);
            if (! in_array($type, ['student_applications', 'weekly_submissions'], true)) unset($rules['from'], $rules['to']);
        }

        return $rules;
    }
}
