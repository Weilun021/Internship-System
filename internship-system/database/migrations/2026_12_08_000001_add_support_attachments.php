<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

use App\Core\Schema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->json('attachments')->nullable();
        });
    }

    public function down(): void
    {
        // Attachment metadata is retained to keep existing private documents accessible.
    }
};
