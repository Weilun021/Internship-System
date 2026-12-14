<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_sessions', function (Blueprint $table): void {
            $table->text('remark')->nullable();
        });
        Schema::table('companies', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
        Schema::table('internship_applications', function (Blueprint $table): void {
            $table->string('offer_source', 20)->default('system');
            $table->json('placement_details')->nullable();
            $table->string('acceptance_form_path')->nullable();
            $table->string('parent_acknowledgement_path')->nullable();
            $table->string('indemnity_path')->nullable();
            $table->string('hired_evidence_path')->nullable();
        });
        Schema::table('assessment_schemes', function (Blueprint $table): void {
            $table->boolean('supervisor_only')->default(false);
            $table->string('scoring_method', 20)->nullable();
        });
        Schema::create('student_resources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->foreignId('training_session_id')->nullable()->constrained('training_sessions');
            $table->string('faculty', 16)->nullable();
            $table->string('category', 40);
            $table->string('title', 160);
            $table->string('document_path');
            $table->string('extension', 8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration preserves placement documents and assessment history. Restore a reviewed backup to reverse it.');
    }
};
