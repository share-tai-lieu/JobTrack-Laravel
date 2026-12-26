<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_identities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->string('provider');
            $table->string('subject');
            $table->timestampTz('last_login_at');
            $table->unique(['provider', 'subject']);
        });
        Schema::create('data_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->enum('kind', ['export', 'delete']);
            $table->enum('status', ['pending', 'processing', 'completed', 'rejected', 'cancelled']);
            $table->timestampTz('requested_at');
            $table->timestampTz('resolved_at')->nullable();
            $table->foreignUuid('handled_by')->nullable()->constrained('users');
            $table->text('reason')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->index(['user_id', 'requested_at']);
        });
        DB::statement("CREATE UNIQUE INDEX open_data_request ON data_requests(user_id,kind) WHERE status IN ('pending','processing')");
    }

    public function down(): void
    {
        Schema::dropIfExists('data_requests');
        Schema::dropIfExists('oauth_identities');
    }
};
