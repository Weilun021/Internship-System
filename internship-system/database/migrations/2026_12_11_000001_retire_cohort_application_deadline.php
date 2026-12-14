<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->dateTime('application_deadline')->nullable()->change();
        });
    }
};
