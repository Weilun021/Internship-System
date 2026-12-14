<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Capsule\Manager as DB;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        foreach ($this->legacyRoles() as $oldRole => $newRole) {
            $userIds = DB::table('users')->where('role', $oldRole)->pluck('id');
            DB::table('users')->whereIn('id', $userIds)->update(['role' => $newRole]);
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
        }
    }

    public function down(): void
    {
        foreach ($this->legacyRoles() as $oldRole => $newRole) {
            $userIds = DB::table('users')->where('role', $newRole)->pluck('id');
            DB::table('users')->whereIn('id', $userIds)->update(['role' => $oldRole]);
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
    }

    private function legacyRoles(): array
    {
        return ['coordinator' => 'admin', 'academic_supervisor' => 'supervisor', 'company_supervisor' => 'company'];
    }
};
