<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('order_payments', 'order_id')->cascadeOnDelete();
            $table->string('path')->unique();
            $table->char('image_digest', 64)->unique();
            $table->unsignedBigInteger('ocr_amount')->nullable();
            $table->string('ocr_reference', 40)->nullable();
            $table->char('ocr_transaction_digest', 64)->nullable();
            $table->boolean('ocr_recipient_matches')->nullable();
            $table->boolean('ocr_bank_matches')->nullable();
            $table->timestamp('ocr_observed_at')->nullable();
            $table->string('result', 25);
            $table->timestamp('uploaded_at');
            $table->boolean('manual_review')->default(false);
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payment_receipts');
    }
};
