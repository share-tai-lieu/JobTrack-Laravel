<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $states = ['Saved', 'Applied', 'Screening', 'Interview', 'Offer', 'Rejected', 'Withdrawn'];
        Schema::create('applications', function (Blueprint $t) use ($states) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->unique(['user_id', 'id']);
            $t->string('company', 250);
            $t->string('position', 250);
            $t->enum('status', $states)->default('Saved');
            foreach (['source', 'source_normalized', 'job_code', 'job_code_normalized', 'location', 'work_mode', 'salary_text', 'next_action'] as $field) {
                $t->string($field)->nullable();
            }
            foreach (['url', 'normalized_url', 'job_description', 'notes'] as $field) {
                $t->text($field)->nullable();
            }
            $t->decimal('salary_min', 16, 2)->nullable();
            $t->decimal('salary_max', 16, 2)->nullable();
            $t->string('currency', 3)->nullable();
            $t->string('period')->nullable();
            $t->date('applied_at')->nullable();
            $t->timestampTz('deadline_at')->nullable();
            $t->timestampTz('next_action_at')->nullable();
            $t->boolean('history_complete')->default(true);
            $t->integer('version')->default(1);
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->index(['user_id', 'status', 'updated_at', 'id']);
            $t->index(['user_id', 'applied_at']);
        });
        DB::statement("ALTER TABLE applications
            ADD CHECK (btrim(company) <> '' AND btrim(position) <> '' AND version > 0),
            ADD CHECK (octet_length(normalized_url) <= 2048),
            ADD CHECK (salary_min >= 0 AND salary_max >= 0 AND salary_min <= salary_max),
            ADD CHECK ((salary_min IS NULL AND salary_max IS NULL) OR (currency IS NOT NULL AND period IS NOT NULL)),
            ADD CHECK ((status='Saved' AND applied_at IS NULL) OR status='Withdrawn' OR (status<>'Saved' AND applied_at IS NOT NULL))");
        $active = "deleted_at IS NULL AND status IN ('Saved','Applied','Screening','Interview')";
        DB::statement("CREATE UNIQUE INDEX active_url ON applications(user_id,normalized_url) WHERE $active AND normalized_url IS NOT NULL");
        DB::statement("CREATE UNIQUE INDEX active_code ON applications(user_id,source_normalized,job_code_normalized) WHERE $active AND source_normalized IS NOT NULL AND job_code_normalized IS NOT NULL");

        Schema::create('application_events', function (Blueprint $t) use ($states) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained();
            $t->uuid('application_id');
            $t->foreign(['user_id', 'application_id'])->references(['user_id', 'id'])->on('applications');
            $t->integer('seq');
            $t->uuid('event_key');
            $t->enum('kind', ['created', 'submitted', 'status_changed', 'response_received', 'trashed', 'restored', 'correction']);
            $t->enum('from_status', $states)->nullable();
            $t->enum('to_status', $states)->nullable();
            $t->date('effective_date')->nullable();
            $t->uuid('corrects_id')->nullable()->unique();
            $t->text('reason')->nullable();
            $t->timestampTz('occurred_at');
            $t->timestampTz('created_at');
            $t->unique(['application_id', 'seq']);
            $t->unique(['user_id', 'event_key']);
            $t->unique(['application_id', 'id']);
            $t->index(['user_id', 'application_id', 'occurred_at']);
            $t->foreign(['application_id', 'corrects_id'])->references(['application_id', 'id'])->on('application_events');
        });
        DB::statement("ALTER TABLE application_events ADD CHECK (seq > 0),
            ADD CHECK (kind <> 'submitted' OR effective_date IS NOT NULL),
            ADD CHECK ((kind='correction' AND corrects_id IS NOT NULL AND reason IS NOT NULL AND btrim(reason)<>'') OR (kind<>'correction' AND corrects_id IS NULL))");

        Schema::create('interviews', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('application_id')->constrained();
            $t->string('title');
            $t->timestampTz('starts_at');
            $t->string('timezone');
            $t->integer('duration_minutes');
            $t->enum('format', ['Online', 'Phone', 'On-site', 'Other']);
            $t->string('location', 2048)->nullable();
            $t->text('preparation')->nullable();
            $t->text('notes')->nullable();
            $t->enum('status', ['Scheduled', 'Completed', 'Cancelled'])->default('Scheduled');
            $t->integer('version')->default(1);
            $t->timestampsTz();
            $t->index(['application_id', 'starts_at']);
        });
        DB::statement('ALTER TABLE interviews ADD CHECK (version > 0 AND duration_minutes > 0)');

        Schema::create('request_receipts', function (Blueprint $t) {
            $t->foreignUuid('user_id')->constrained();
            $t->string('scope');
            $t->uuid('request_key');
            $t->primary(['user_id', 'scope', 'request_key']);
            $t->string('fingerprint', 64);
            $t->uuid('result_id');
            $t->integer('result_code');
            $t->timestampTz('expires_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['request_receipts', 'interviews', 'application_events', 'applications'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
