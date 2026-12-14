<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportRun extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'filters',
        'row_count',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
        ];
    }
}
