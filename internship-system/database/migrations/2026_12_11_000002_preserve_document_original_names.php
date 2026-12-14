<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        foreach (['application_documents', 'progress_submissions', 'submission_versions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('original_name', 200)->nullable();
            });
        }
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('registration_document_name', 200)->nullable();
        });
    }
};
