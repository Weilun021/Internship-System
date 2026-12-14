<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_resumes', function (Blueprint $table): void {
            $table->string('original_name', 200)->nullable()->after('document_path');
        });
    }

    public function down(): void
    {
        Schema::table('student_resumes', function (Blueprint $table): void {
            $table->dropColumn('original_name');
        });
    }
};
