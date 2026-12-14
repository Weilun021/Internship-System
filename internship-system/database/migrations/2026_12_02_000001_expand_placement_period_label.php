<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Capsule\Manager as DB;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_placements', function (Blueprint $table): void {
            $table->string('training_period', 120)->change();
        });
    }

    public function down(): void
    {
        $length = DB::connection()->getDriverName() === 'sqlite' ? 'LENGTH' : 'CHAR_LENGTH';
        if (DB::table('internship_placements')->whereRaw($length.'(training_period) > 100')->exists()) {
            throw new RuntimeException('Preserve long training-period labels before reverting this migration.');
        }
        Schema::table('internship_placements', function (Blueprint $table): void {
            $table->string('training_period', 100)->change();
        });
    }
};
