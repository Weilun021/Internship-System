<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

// Add session, review, workplace, communication, and assessment records without replacing existing data.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createTable('training_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->dateTime('application_deadline');
            $table->string('status')->default('open');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        $this->createTable('supervisor_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('supervisor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['training_session_id', 'student_id']);
        });
        $this->extendTable('users', 'education', function (Blueprint $table): void {
            $table->text('education')->nullable();
            $table->text('skills')->nullable();
        });
        $this->createTable('student_resumes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('document_path');
            $table->timestamps();
        });
        $this->extendTable('companies', 'address', function (Blueprint $table): void {
            $table->string('address', 500)->nullable();
            $table->string('industry', 160)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->string('registration_document_path')->nullable();
            $table->string('verification_status')->default('pending');
            $table->text('verification_comment')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
        });
        $this->extendTable('internship_opportunities', 'training_session_id', function (Blueprint $table): void {
            $table->foreignId('training_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('allowance', 10, 2)->nullable();
            $table->text('requirements')->nullable();
        });
        $this->extendTable('internship_applications', 'training_session_id', function (Blueprint $table): void {
            $table->foreignId('training_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('student_resume_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('proposed_start')->nullable();
            $table->date('proposed_end')->nullable();
            $table->string('agreement_path')->nullable();
            $table->string('academic_decision')->default('pending');
            $table->text('academic_comment')->nullable();
            $table->foreignId('academic_reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('academic_reviewed_at')->nullable();
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('request_submitted_at')->nullable();
        });
        $this->createTable('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_application_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('kind');
            $table->string('document_path');
            $table->timestamps();
        });
        $this->createTable('record_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('record_type');
            $table->unsignedBigInteger('record_id');
            $table->json('before_values');
            $table->json('after_values');
            $table->string('reason', 500)->nullable();
            $table->timestamps();
        });
        $this->extendTable('internship_placements', 'training_session_id', function (Blueprint $table): void {
            $table->foreignId('training_session_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
        });
        $this->extendTable('progress_submissions', 'company_verification', function (Blueprint $table): void {
            $table->string('company_verification')->default('pending');
            $table->string('report_category')->nullable();
        });
        $this->createTable('logbook_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_version_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision');
            $table->text('feedback');
            $table->timestamps();
        });
        $this->createTable('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->constrained()->restrictOnDelete();
            $table->date('attended_on');
            $table->string('status');
            $table->string('starts_at', 5)->nullable();
            $table->string('ends_at', 5)->nullable();
            $table->text('notes')->nullable();
            $table->string('verification')->default('pending');
            $table->text('verification_comment')->nullable();
            $table->timestamps();
            $table->unique(['internship_placement_id', 'attended_on']);
        });
        $this->createTable('leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('reason');
            $table->string('decision')->default('pending');
            $table->text('decision_comment')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        $this->createTable('supervision_meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('internship_application_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('kind');
            $table->dateTime('scheduled_at');
            $table->string('location', 500);
            $table->text('notes')->nullable();
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });
        $this->createTable('placement_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->constrained()->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->string('channel');
            $table->text('body');
            $table->timestamps();
        });
        $this->createTable('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->text('body');
            $table->string('audience')->default('all');
            $table->string('faculty')->nullable();
            $table->string('branch')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        $this->createTable('user_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('route_name');
            $table->unsignedBigInteger('record_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        $this->createTable('assessment_schemes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('academic_weight')->nullable();
            $table->unsignedInteger('company_weight')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });
        $this->createTable('assessment_criteria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_scheme_id')->constrained()->restrictOnDelete();
            $table->string('reviewer_type');
            $table->string('label', 160);
            $table->unsignedInteger('weight');
            $table->unsignedInteger('maximum_score')->nullable();
            $table->json('rating_options')->nullable();
            $table->timestamps();
        });
        $this->createTable('internship_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->constrained()->restrictOnDelete();
            $table->foreignId('assessment_scheme_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('reviewer_type');
            $table->string('status')->default('draft');
            $table->json('scores')->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedBigInteger('score_micros')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->dateTime('due_at');
            $table->timestamps();
            $table->unique(['internship_placement_id', 'reviewer_type'], 'evaluation_placement_type_unique');
        });
        if (! collect(Schema::getIndexes('internship_evaluations'))->contains('name', 'evaluation_placement_type_unique')) {
            Schema::table('internship_evaluations', function (Blueprint $table): void {
                $table->unique(['internship_placement_id', 'reviewer_type'], 'evaluation_placement_type_unique');
            });
        }
        $this->createTable('evaluation_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_evaluation_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->json('scores')->nullable();
            $table->text('feedback')->nullable();
            $table->string('action');
            $table->string('reason', 500)->nullable();
            $table->timestamps();
        });
        $this->createTable('assessment_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('assessment_scheme_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('score_hundredths');
            $table->foreignId('finalised_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });
        $this->createTable('report_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->json('filters');
            $table->unsignedInteger('row_count');
            $table->timestamps();
        });
    }

    private function createTable(string $name, callable $definition): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }

    private function extendTable(string $name, string $column, callable $definition): void
    {
        if (! Schema::hasColumn($name, $column)) {
            Schema::table($name, $definition);
        }
    }

    public function down(): void
    {
        foreach (['report_runs', 'assessment_results', 'evaluation_revisions', 'internship_evaluations',
            'assessment_criteria', 'assessment_schemes', 'user_alerts', 'announcements', 'placement_messages',
            'supervision_meetings', 'leave_requests', 'attendance_records', 'logbook_verifications'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::dropIfExists('record_changes');
        Schema::dropIfExists('application_documents');
        Schema::table('progress_submissions', fn (Blueprint $table) => $table->dropColumn(['company_verification', 'report_category']));
        Schema::table('internship_placements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('training_session_id');
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn('confirmed_at');
        });
        Schema::table('internship_applications', function (Blueprint $table): void {
            foreach (['training_session_id', 'supervisor_id', 'student_resume_id', 'academic_reviewed_by'] as $field) {
                $table->dropConstrainedForeignId($field);
            }
            $table->dropColumn(['proposed_start', 'proposed_end', 'agreement_path', 'academic_decision', 'academic_comment', 'academic_reviewed_at', 'offered_at', 'request_submitted_at']);
        });
        Schema::table('internship_opportunities', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('training_session_id');
            $table->dropColumn(['allowance', 'requirements']);
        });
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['address', 'industry', 'registration_number', 'registration_document_path',
                'verification_status', 'verification_comment', 'verified_at']);
        });
        Schema::dropIfExists('student_resumes');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['education', 'skills']));
        Schema::dropIfExists('supervisor_assignments');
        Schema::dropIfExists('training_sessions');
    }
};
