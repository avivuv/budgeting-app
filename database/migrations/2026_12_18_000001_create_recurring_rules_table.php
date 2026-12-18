<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedBigInteger('amount');
            $table->foreignId('wallet_id')->constrained();
            $table->foreignId('category_id')->constrained();
            $table->string('note', 255)->nullable();
            $table->string('frequency', 20);
            $table->unsignedSmallInteger('interval')->default(1);
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->date('next_run_at');
            $table->date('end_at')->nullable();
            $table->boolean('auto_create')->default(true);
            $table->unsignedTinyInteger('remind_days_before')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('paused_reason', 255)->nullable();
            $table->date('last_run_at')->nullable();
            $table->date('last_reminded_for_date')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['family_id', 'is_active', 'next_run_at']);
            $table->index(['is_active', 'next_run_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('recurring_rule_id')
                ->references('id')
                ->on('recurring_rules')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['recurring_rule_id']);
        });

        Schema::dropIfExists('recurring_rules');
    }
};
