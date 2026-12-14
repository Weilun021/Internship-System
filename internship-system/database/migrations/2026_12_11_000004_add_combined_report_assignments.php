<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::create('report_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('users');
            $table->foreignId('training_session_id')->constrained('training_sessions');
            $table->string('title', 160);
            $table->text('description');
            $table->dateTime('due_at');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });
        Schema::table('submission_requirements', function (Blueprint $table): void {
            $table->foreignId('report_assignment_id')->nullable()->constrained('report_assignments');
            $table->text('description')->nullable();
        });
        Schema::table('progress_submissions', function (Blueprint $table): void {
            $table->unsignedInteger('edit_revision')->default(0);
        });
        Schema::create('submission_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('progress_submission_id')->constrained('progress_submissions');
            $table->string('report_section', 20);
            $table->string('document_path');
            $table->string('original_name');
            $table->boolean('is_current')->default(true);
            $table->timestamps();
        });
        Schema::create('submission_version_attachments', function (Blueprint $table): void {
            $table->foreignId('submission_version_id')->constrained('submission_versions');
            $table->foreignId('submission_attachment_id')->constrained('submission_attachments');
            $table->primary(['submission_version_id', 'submission_attachment_id'], 'submission_version_attachment_primary');
        });
    }
};
