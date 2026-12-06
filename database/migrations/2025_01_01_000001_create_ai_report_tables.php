<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_reports', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('question');
            $table->string('title')->nullable();
            $table->text('summary')->nullable();
            $table->json('columns')->nullable();
            $table->json('rows')->nullable();
            $table->json('totals')->nullable();
            $table->string('chart_type')->nullable();
            $table->json('meta')->nullable();
            $table->longText('graphql_query')->nullable();
            $table->json('graphql_variables')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_report_rules', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('target');
            $table->string('role')->nullable();
            $table->string('except_role')->nullable();
            $table->text('payload')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_report_rule_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_report_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->json('context')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_report_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('ai_report_id')->nullable();
            $table->string('frequency');
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->boolean('last_day_of_month')->default(false);
            $table->time('time');
            $table->string('timezone')->default('Asia/Karachi');
            $table->json('recipients');
            $table->string('format')->default('csv');
            $table->boolean('active')->default(true);
            $table->boolean('skip_if_empty')->default(false);
            $table->boolean('only_if_changed')->default(false);
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_report_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->string('status');
            $table->text('error')->nullable();
            $table->unsignedInteger('row_count')->nullable();
            $table->string('checksum')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_report_deliveries');
        Schema::dropIfExists('ai_report_schedules');
        Schema::dropIfExists('ai_report_logs');
        Schema::dropIfExists('ai_report_rule_audits');
        Schema::dropIfExists('ai_report_rules');
        Schema::dropIfExists('ai_reports');
    }
};
