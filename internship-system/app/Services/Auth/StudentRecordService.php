<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Enums\AccountStatus;
use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\WorkflowRules;
use App\Validation\Rule;
use App\Validation\Validator;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;

class StudentRecordService
{
    public function rules(?User $student = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120', \App\Support\PersonName::withoutNumbers()],
            'email' => ['required', 'email', 'ends_with:@student.tarc.edu.my', 'max:254', Rule::unique('users')->ignore($student?->id)],
            'student_id' => ['required', 'string', 'regex:/\A[0-9]{7}\z/', Rule::unique('users')->ignore($student?->id)],
            'phone_number' => ['nullable', 'string', PhoneNumber::RULE],
            'faculty' => ['nullable', Rule::enum(Faculty::class)],
            'branch' => ['nullable', Rule::enum(Branch::class)],
        ];
    }

    public function create(User $admin, array $data): User
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        $validated = Validator::make($data, $this->rules())->validate();
        $student = new User($validated + ['password' => $data['password'] ?? Str::random(48)]);
        $student->forceFill(['role' => UserRole::Student, 'status' => AccountStatus::Active, 'created_by' => $admin->id,
            'student_id' => $validated['student_id'], 'faculty' => $validated['faculty'] ?? null, 'branch' => $validated['branch'] ?? null])->save();

        return $student;
    }

    public function preview(string $path): array
    {
        $stream = fopen($path, 'r');
        try {
            $headers = fgetcsv($stream, 0, ',', '"', '');
            WorkflowRules::check(in_array($headers, [['name', 'email', 'student_id'], ['name', 'email', 'student_id', 'phone_number', 'faculty', 'branch']], true),
                'Use the CSV header: name,email,student_id', 'document');
            $rows = [];
            $emails = [];
            $ids = [];
            while (($cells = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($cells === [null]) {
                    continue;
                }
                WorkflowRules::check(count($cells) === count($headers) && count($rows) < 200, 'Use the matching columns and at most 200 students per import.', 'document');
                $row = array_combine($headers, $cells);
                foreach (['phone_number', 'faculty', 'branch'] as $field) {
                    if (($row[$field] ?? '') === '') {
                        $row[$field] = null;
                    }
                }
                $row['email'] = Str::lower(trim($row['email']));
                $row = Validator::make($row, $this->rules())->validate();
                WorkflowRules::check(! isset($emails[$row['email']], $ids[$row['student_id']])
                    && ! isset($emails[$row['email']]) && ! isset($ids[$row['student_id']]), 'The CSV contains a repeated email or Student ID.', 'document');
                $emails[$row['email']] = true;
                $ids[$row['student_id']] = true;
                $rows[] = $row;
            }
            WorkflowRules::check($rows !== [], 'The CSV has no student records.', 'document');

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    public function import(User $admin, array $rows): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($admin, $rows): void {
            foreach ($rows as $row) {
                $this->create($admin, $row);
            }
        });
    }
}
