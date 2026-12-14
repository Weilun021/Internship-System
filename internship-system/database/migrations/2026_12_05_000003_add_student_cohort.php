<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('training_session_id')->nullable()->constrained('training_sessions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Student cohort selections must be preserved.');
    }
};
