<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::table('user_alerts', function (Blueprint $table): void {
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
        });
    }
};
