<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::create('student_cohort_expiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('training_session_id')->constrained('training_sessions')->restrictOnDelete();
            $table->timestamp('expired_at');
            $table->unique(['student_id', 'training_session_id']);
        });
    }
};
