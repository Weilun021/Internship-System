<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_opportunities', function (Blueprint $table) {
            $table->string('working_arrangement', 30)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
        });
        Schema::table('internship_applications', function (Blueprint $table) {
            $table->dateTime('offer_due_at')->nullable();
            $table->json('offer_summary')->nullable();
        });
        Schema::table('supervision_meetings', fn (Blueprint $table) => $table->dateTime('ends_at')->nullable());
        Schema::create('interview_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('method', 30);
            $table->string('location', 500);
            $table->text('instructions')->nullable();
            $table->string('status', 20)->default('offered');
            $table->timestamps();
        });
        Schema::create('recruitment_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->string('kind', 30);
            $table->text('body');
            $table->timestamps();
        });
        Schema::create('offer_deadline_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users');
            $table->dateTime('previous_due_at')->nullable();
            $table->dateTime('due_at');
            $table->text('reason');
            $table->timestamps();
        });
        Schema::create('offer_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internship_application_id')->constrained()->cascadeOnDelete();
            $table->dateTime('due_at');
            $table->string('kind', 20);
            $table->timestamps();
            $table->unique(['internship_application_id', 'due_at', 'kind'], 'offer_reminder_once');
        });
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('category', 40);
            $table->string('subject', 160);
            $table->text('body');
            $table->string('status', 30)->default('pending');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();
        });
        Schema::create('support_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->string('status', 30);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['support_replies', 'support_tickets', 'offer_reminders', 'offer_deadline_events', 'recruitment_notes', 'interview_slots'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('supervision_meetings', fn (Blueprint $table) => $table->dropColumn('ends_at'));
        Schema::table('internship_applications', fn (Blueprint $table) => $table->dropColumn(['offer_due_at', 'offer_summary']));
        Schema::table('internship_opportunities', fn (Blueprint $table) => $table->dropColumn(['working_arrangement', 'starts_on', 'ends_on']));
    }
};
