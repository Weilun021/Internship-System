<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

use App\Core\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('registration_verification_required')->default(false);
        });
    }
};
