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
            $table->string('faculty', 10)->nullable()->after('student_id');
            $table->string('branch', 20)->nullable()->after('faculty');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['faculty', 'branch']);
        });
    }
};
