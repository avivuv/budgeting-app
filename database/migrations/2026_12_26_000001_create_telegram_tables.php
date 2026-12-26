<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('telegram_user_id')->nullable()->unique();
            $table->bigInteger('telegram_chat_id')->nullable();
            $table->boolean('telegram_notifications_enabled')->default(true);
            $table->foreignId('telegram_default_family_id')->nullable()->constrained('families')->nullOnDelete();
        });
        Schema::create('telegram_link_codes', function (Blueprint $table) {
            $table->id();
            $table->char('code_hash', 64)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_family_id')->nullable()->constrained('families')->cascadeOnDelete();
            $table->string('purpose', 10);
            $table->timestamp('expires_at')->index();
        });
        Schema::create('telegram_chats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('chat_id')->unique();
            $table->string('title')->default('');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('telegram_updates', function (Blueprint $table) {
            $table->id();
            $table->char('bot_key', 64);
            $table->unsignedBigInteger('update_id');
            $table->longText('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['bot_key', 'update_id']);
        });
        Schema::create('telegram_drafts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('chat_id');
            $table->unsignedBigInteger('message_id')->nullable();
            $table->string('kind', 15)->default('transaction');
            $table->string('status', 15)->default('pending');
            $table->json('payload');
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('receipt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['chat_id', 'message_id']);
        });
        Schema::create('telegram_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_key', 100)->nullable()->unique();
            $table->foreignId('target_family_id')->nullable()->constrained('families')->cascadeOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->uuid('draft_id')->nullable();
            $table->bigInteger('chat_id');
            $table->string('method', 40)->default('sendMessage');
            $table->longText('payload');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['telegram_outbox', 'telegram_drafts', 'telegram_updates', 'telegram_chats', 'telegram_link_codes'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('telegram_default_family_id');
            $table->dropColumn(['telegram_user_id', 'telegram_chat_id', 'telegram_notifications_enabled']);
        });
    }
};
