<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resume_optimizations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->uuid('request_key');
            $t->unique(['user_id', 'request_key']);
            $t->uuid('application_id')->nullable();
            $t->foreign(['user_id', 'application_id'])->references(['user_id', 'id'])->on('applications');
            foreach (['source_version_id', 'output_version_id'] as $column) {
                $t->uuid($column)->nullable();
                $t->foreign(['user_id', $column])->references(['user_id', 'id'])->on('resume_versions');
            }
            $t->unique('output_version_id');
            $t->text('cv');
            $t->text('jd')->nullable();
            $t->string('target', 500)->nullable();
            $t->text('keywords')->nullable();
            $t->timestampsTz();
            $t->index(['user_id', 'created_at']);
        });
        Schema::create('chat_messages', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->text('question');
            $t->text('answer');
            $t->string('destination');
            $t->timestampsTz();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('resume_optimizations');
    }
};
