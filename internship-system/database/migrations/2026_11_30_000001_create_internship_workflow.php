<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('account_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('previous_role');
            $table->string('new_role');
            $table->string('previous_status');
            $table->string('new_status');
            $table->string('reason', 500);
            $table->timestamp('created_at');
        });
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('recruiting_status')->default('not_confirmed');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('internship_opportunities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('title', 160);
            $table->string('location', 160);
            $table->text('description');
            $table->string('status')->default('needs_review');
            $table->date('closing_date')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('opportunity_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_opportunity_id')->constrained()->cascadeOnDelete();
            $table->string('previous_status');
            $table->string('new_status');
            $table->timestamp('created_at');
        });
        Schema::create('internship_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('internship_opportunity_id')->constrained()->restrictOnDelete();
            $table->text('message')->nullable();
            $table->string('company_response')->default('pending');
            $table->string('student_decision')->default('pending');
            $table->string('admin_decision')->default('pending');
            $table->string('offer_letter_path')->nullable();
            $table->text('review_comment')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'internship_opportunity_id'], 'student_opportunity_unique');
        });
        Schema::create('internship_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('internship_opportunity_id')->constrained()->cascadeOnDelete();
            $table->string('message');
            $table->timestamp('created_at');
        });
        Schema::create('internship_placements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_application_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supervisor_id')->constrained('users')->restrictOnDelete();
            $table->string('training_period', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('lifecycle_status')->default('confirmed');
            $table->timestamps();
            $table->index(['student_id', 'training_period']);
        });
        Schema::create('workflow_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('internship_application_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('internship_placement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('action');
            $table->timestamp('created_at');
        });
        Schema::create('submission_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('kind');
            $table->string('title', 160);
            $table->date('week_start')->nullable();
            $table->dateTime('due_at');
            $table->timestamps();
        });
        Schema::create('progress_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('internship_placement_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_requirement_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('kind');
            $table->date('week_start')->nullable();
            $table->string('title', 160);
            $table->text('activities')->nullable();
            $table->text('tasks')->nullable();
            $table->text('learning')->nullable();
            $table->text('challenges')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['internship_placement_id', 'kind', 'week_start'], 'placement_week_unique');
        });
        Schema::create('submission_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('progress_submission_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->json('content');
            $table->string('document_path')->nullable();
            $table->timestamp('created_at');
            $table->unique(['progress_submission_id', 'revision']);
        });
        Schema::create('submission_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision');
            $table->text('feedback');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['submission_reviews', 'submission_versions', 'progress_submissions', 'submission_requirements',
            'workflow_events', 'internship_placements', 'internship_notices', 'internship_applications', 'opportunity_changes',
            'internship_opportunities', 'companies', 'account_changes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
