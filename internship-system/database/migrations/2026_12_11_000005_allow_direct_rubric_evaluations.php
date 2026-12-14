<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::table('internship_evaluations', function (Blueprint $table): void {
            $table->dateTime('due_at')->nullable()->change();
        });
    }
};
