<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->softDeletes();
        });

        Schema::create('supervisor_capacities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('training_session_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('capacity');
            $table->unique(['supervisor_id', 'training_session_id']);
            $table->timestamps();
        });

        Schema::table('assessment_schemes', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->boolean('point_based')->default(false);
            $table->unsignedInteger('publication_number')->nullable();
        });

        Schema::table('assessment_criteria', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::table('student_resources', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->string('original_name', 200)->nullable();
        });

        Schema::create('student_resource_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_resource_id')->constrained()->cascadeOnDelete();
            $table->string('original_name', 200);
            $table->string('document_path');
            $table->string('extension', 8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('The new workflow records must be preserved.');
    }
};
