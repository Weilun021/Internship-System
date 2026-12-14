<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['course', 'university', 'preferred_positions', 'preferred_location'] as $field) {
                $table->string($field)->nullable();
            }
            foreach (['portfolio_url', 'github_url', 'linkedin_url'] as $field) {
                $table->text($field)->nullable();
            }
            $table->decimal('cgpa', 3, 2)->nullable();
            $table->date('available_from')->nullable();
            $table->date('available_until')->nullable();
            $table->foreignId('talent_resume_id')->nullable()->constrained('student_resumes')->nullOnDelete();
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->text('website')->nullable();
            $table->text('description')->nullable();
        });
        Schema::table('internship_opportunities', function (Blueprint $table) {
            $table->text('required_skills')->nullable();
            $table->string('duration')->nullable();
            $table->text('application_question')->nullable();
        });
        Schema::table('internship_applications', function (Blueprint $table) {
            $table->json('candidate_snapshot')->nullable();
            $table->text('application_answer')->nullable();
            $table->timestamp('hr_reviewed_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
        });
        Schema::table('supervision_meetings', function (Blueprint $table) {
            $table->string('method')->nullable();
            $table->string('student_reply')->nullable();
            $table->text('reply_note')->nullable();
        });
        Schema::create('application_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_application_id')->constrained();
            $table->foreignId('sender_id')->constrained('users');
            $table->text('body');
            $table->timestamps();
        });
        Schema::create('talent_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_opportunity_id')->constrained();
            $table->foreignId('student_id')->constrained('users');
            $table->timestamps();
            $table->unique(['internship_opportunity_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_invitations');
        Schema::dropIfExists('application_messages');
        Schema::table('supervision_meetings', fn (Blueprint $table) => $table->dropColumn(['method', 'student_reply', 'reply_note']));
        Schema::table('internship_applications', fn (Blueprint $table) => $table->dropColumn(['candidate_snapshot', 'application_answer', 'hr_reviewed_at', 'withdrawn_at']));
        Schema::table('internship_opportunities', fn (Blueprint $table) => $table->dropColumn(['required_skills', 'duration', 'application_question']));
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['website', 'description']));
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('talent_resume_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['course', 'university', 'preferred_positions', 'preferred_location',
            'portfolio_url', 'github_url', 'linkedin_url', 'cgpa', 'available_from', 'available_until']));
    }
};
