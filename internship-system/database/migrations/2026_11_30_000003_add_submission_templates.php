<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use App\Core\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->constrained()->restrictOnDelete();
            $table->string('kind');
            $table->string('title', 160);
            $table->text('instructions');
            $table->timestamps();
        });
        Schema::table('submission_requirements', function (Blueprint $table): void {
            $table->foreignId('submission_template_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('submission_requirements', fn (Blueprint $table) => $table->dropConstrainedForeignId('submission_template_id'));
        Schema::dropIfExists('submission_templates');
    }
};
