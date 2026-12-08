<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });
        Schema::create('support_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('guest_key')->nullable()->unique();
            $table->unsignedBigInteger('admin_read_message_id')->default(0);
            $table->unsignedBigInteger('customer_read_message_id')->default(0);
            $table->unsignedBigInteger('last_customer_message_id')->default(0);
            $table->unsignedBigInteger('last_admin_message_id')->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps(6);
            $table->index(['user_id', 'updated_at']);
        });
        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role', 12);
            $table->text('body');
            $table->timestamp('created_at', 6);
            $table->index(['support_conversation_id', 'id']);
        });
        Schema::create('support_ai_questions', function (Blueprint $table) {
            $table->id();
            $table->string('topic', 30);
            $table->string('result', 20);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ai_questions');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_conversations');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['locked_at', 'last_login_at']));
    }
};
