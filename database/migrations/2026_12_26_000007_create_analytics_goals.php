<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_goals', function (Blueprint $table) {
            $table->foreignUuid('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->integer('weekly_applications')->nullable();
            $table->integer('monthly_interviews')->nullable();
            $table->integer('target_offers')->nullable();
            $table->timestampTz('updated_at');
        });
        DB::statement('ALTER TABLE analytics_goals ADD CHECK (weekly_applications > 0),
            ADD CHECK (monthly_interviews > 0), ADD CHECK (target_offers > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_goals');
    }
};
