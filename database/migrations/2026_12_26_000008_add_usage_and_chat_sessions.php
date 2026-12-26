<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $t) {
            $t->uuid('session_id')->nullable();
            $t->uuid('request_key')->nullable();
            $t->unique(['user_id', 'session_id', 'request_key']);
            $t->index(['user_id', 'session_id', 'created_at', 'id']);
        });
        Schema::create('ai_usage_events', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->string('feature');
            $t->uuid('request_key');
            $t->string('model');
            $t->string('prompt_version');
            $t->date('period_start');
            $t->integer('units')->default(1);
            $t->enum('status', ['reserved', 'completed', 'released']);
            $t->timestampTz('reserved_until')->nullable();
            $t->timestampTz('consented_at');
            $t->integer('elapsed_ms')->nullable();
            $t->timestampsTz();
            $t->unique(['user_id', 'feature', 'request_key']);
            $t->index(['user_id', 'feature', 'period_start', 'status']);
        });
        Schema::table('resume_optimizations', function (Blueprint $t) {
            $t->jsonb('proposals')->nullable();
            $t->timestampTz('consented_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('resume_optimizations', fn (Blueprint $t) => $t->dropColumn('proposals', 'consented_at'));
        Schema::dropIfExists('ai_usage_events');
        Schema::table('chat_messages', fn (Blueprint $t) => $t->dropColumn('session_id', 'request_key'));
    }
};
