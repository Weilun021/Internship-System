<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->char('student_id', 7)->nullable()->unique()->after('phone_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['student_id']);
            $table->dropColumn('student_id');
        });
    }
};
