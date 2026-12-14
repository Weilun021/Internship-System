<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::table('submission_requirements', function (Blueprint $table): void {
            $table->string('report_category', 20)->nullable();
        });
    }
};
