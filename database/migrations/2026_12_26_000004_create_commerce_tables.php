<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->string('plan')->default('pro');
            $table->string('pricing_version');
            $table->bigInteger('amount');
            $table->string('currency', 3)->default('VND');
            $table->integer('duration_days');
            $table->string('provider');
            $table->string('provider_order_id')->nullable();
            $table->string('transfer_code')->unique();
            $table->uuid('request_key');
            $table->enum('status', ['pending', 'cancelled', 'expired', 'review', 'completed'])->default('pending');
            $table->timestampTz('created_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('completed_at')->nullable();
            $table->unique(['user_id', 'request_key']);
            $table->unique(['provider', 'provider_order_id']);
            $table->unique(['user_id', 'id']);
            $table->index(['user_id', 'created_at', 'id']);
        });
        DB::statement("ALTER TABLE payment_orders ADD CHECK (amount>0 AND currency='VND' AND duration_days>0 AND expires_at>created_at AND (status='completed')=(completed_at IS NOT NULL))");
        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider');
            $table->string('event_key');
            $table->string('transaction_ref')->nullable();
            $table->string('order_ref');
            $table->foreignUuid('order_id')->nullable()->constrained('payment_orders');
            $table->bigInteger('amount');
            $table->string('currency', 3);
            $table->timestampTz('received_at');
            $table->timestampTz('processed_at')->nullable();
            $table->string('result');
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users');
            $table->timestampTz('reviewed_at')->nullable();
            $table->text('resolution')->nullable();
            $table->unique(['provider', 'event_key']);
            $table->index(['order_id', 'received_at']);
        });
        Schema::create('memberships', function (Blueprint $table) {
            $table->foreignUuid('user_id')->primary()->constrained();
            $table->enum('tier', ['free', 'pro']);
            $table->timestampTz('pro_expires_at')->nullable();
            $table->timestampTz('updated_at');
        });
        DB::statement("ALTER TABLE memberships ADD CHECK (tier <> 'pro' OR pro_expires_at IS NOT NULL)");
        Schema::create('membership_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('order_id');
            $table->foreign(['user_id', 'order_id'])->references(['user_id', 'id'])->on('payment_orders');
            $table->enum('kind', ['grant', 'adjustment']);
            $table->string('provider');
            $table->string('transaction_ref')->nullable();
            $table->timestampTz('previous_expiry')->nullable();
            $table->timestampTz('new_expiry')->nullable();
            $table->timestampTz('created_at');
        });
        DB::statement("ALTER TABLE membership_events ADD CHECK (kind <> 'grant' OR (NULLIF(transaction_ref,'') IS NOT NULL AND new_expiry IS NOT NULL))");
        DB::statement("CREATE UNIQUE INDEX one_grant_per_order ON membership_events(order_id) WHERE kind='grant'");
        DB::statement("CREATE UNIQUE INDEX one_grant_per_payment ON membership_events(provider,transaction_ref) WHERE kind='grant'");
        Schema::create('role_audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_id')->nullable()->constrained('users');
            $table->foreignUuid('target_id')->nullable()->constrained('users');
            foreach (['action', 'old_role', 'new_role', 'old_status', 'new_status'] as $column) {
                $table->string($column);
            }
            $table->text('reason');
            $table->timestampTz('created_at');
            $table->index(['target_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['role_audits', 'membership_events', 'memberships', 'payment_webhook_events', 'payment_orders'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
