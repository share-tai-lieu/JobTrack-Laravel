<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->string('name');
            $t->boolean('is_master')->default(false);
            $t->timestampTz('archived_at')->nullable();
            $t->timestampsTz();
            $t->unique(['user_id', 'id']);
        });
        DB::statement('CREATE UNIQUE INDEX one_master ON resumes(user_id) WHERE is_master AND archived_at IS NULL');

        Schema::create('resume_versions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->uuid('resume_id');
            $t->foreign(['user_id', 'resume_id'])->references(['user_id', 'id'])->on('resumes');
            $t->integer('number');
            $t->jsonb('snapshot');
            $t->enum('origin', ['manual', 'duplicate', 'import', 'ai']);
            $t->timestampTz('created_at');
            $t->unique(['user_id', 'id']);
            $t->unique(['resume_id', 'number']);
        });
        DB::statement('ALTER TABLE resume_versions ADD CHECK (number > 0)');
        Schema::create('application_resume_links', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->uuid('application_id');
            $t->uuid('resume_version_id');
            $t->foreign(['user_id', 'application_id'], 'link_application')->references(['user_id', 'id'])->on('applications');
            $t->foreign(['user_id', 'resume_version_id'], 'link_version')->references(['user_id', 'id'])->on('resume_versions');
            $t->timestampTz('linked_at');
            $t->timestampTz('submitted_at')->nullable();
            $t->boolean('is_current');
            $t->index(['application_id', 'submitted_at']);
        });
        DB::statement('CREATE UNIQUE INDEX one_current_cv ON application_resume_links(application_id) WHERE is_current');
    }

    public function down(): void
    {
        Schema::dropIfExists('application_resume_links');
        Schema::dropIfExists('resume_versions');
        Schema::dropIfExists('resumes');
    }
};
