<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        foreach (['internship_evaluations', 'evaluation_revisions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->json('criterion_comments')->nullable();
            });
        }
    }
};
