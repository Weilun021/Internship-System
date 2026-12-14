<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    public const ACADEMIC_AUDIENCE = 'student_supervisor';

    public const AUDIENCES = [
        'all' => 'All users',
        'student' => 'Students',
        'supervisor' => 'Supervisors',
        self::ACADEMIC_AUDIENCE => 'Students and Supervisors',
        'company' => 'Companies',
    ];

    protected $fillable = [
        'created_by',
        'title',
        'body',
        'audience',
        'faculty',
        'branch',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }
}
