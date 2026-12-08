<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bank_transfer_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('enabled')->default(false);
            $table->string('bank_name', 100)->nullable();
            $table->text('account_name')->nullable();
            $table->text('account_number')->nullable();
            $table->unsignedSmallInteger('hold_minutes')->nullable();
            $table->timestamps();
        });
        DB::table('bank_transfer_settings')->insert(['id' => 1, 'enabled' => false]);
        Schema::create('order_payments', function (Blueprint $table) {
            $table->foreignId('order_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('status', 25)->index();
            $table->unsignedBigInteger('expected_amount');
            $table->string('reference', 40)->nullable()->unique();
            $table->text('bank_snapshot')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->char('bank_transaction_digest', 64)->nullable()->unique();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('bank_transfer_settings');
    }
};
