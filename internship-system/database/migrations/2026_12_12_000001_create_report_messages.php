<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::create('report_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_requirement_id')->constrained()->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->string('kind', 20);
            $table->text('body');
            $table->timestamp('created_at');
            $table->index(['submission_requirement_id', 'id']);
        });
    }
};
