<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        if (! Schema::hasColumn('internship_opportunities', 'working_hours')) {
            Schema::table('internship_opportunities', function (Blueprint $table): void {
                $table->string('working_hours', 200)->nullable();
            });
        }
    }
};
