<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::table('report_assignments', function (Blueprint $table): void {
            $table->json('report_items')->nullable();
        });
        Schema::table('submission_requirements', function (Blueprint $table): void {
            $table->string('report_item_key', 32)->nullable();
            $table->unique(['report_assignment_id', 'internship_placement_id', 'report_item_key'], 'report_recipient_item_unique');
        });
    }
};
