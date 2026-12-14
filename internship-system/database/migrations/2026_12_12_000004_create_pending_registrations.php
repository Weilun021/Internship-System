<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::create('pending_registrations', function (Blueprint $table): void {
            $table->string('id', 64)->primary();
            $table->string('email', 254)->index();
            $table->text('payload');
            $table->string('code_hash')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('expires_at')->index();
        });
    }
};
