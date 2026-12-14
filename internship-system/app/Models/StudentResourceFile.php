<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentResourceFile extends Model
{
    protected $fillable = ['original_name', 'document_path', 'extension'];

    protected $hidden = ['document_path'];
}
