<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('checkout_key')->nullable();
            $table->unsignedBigInteger('order_subtotal')->nullable();
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->json('pricing_snapshot')->nullable();
            $table->unique(['user_id', 'checkout_key']);
        });
        Schema::create('loyalty_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->unsignedInteger('priority')->unique();
            $table->unsignedInteger('min_orders')->default(0);
            $table->unsignedBigInteger('min_spend')->default(0);
            $table->string('discount_type', 10)->default('percent');
            $table->unsignedBigInteger('discount_value')->default(0);
            $table->unsignedBigInteger('max_discount')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('loyalty_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_key', 80)->unique();
            $table->string('event_type', 20);
            $table->smallInteger('orders_delta');
            $table->bigInteger('spend_delta');
            $table->string('tier_before', 60)->nullable();
            $table->string('tier_after', 60)->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('code', 40)->nullable()->unique();
            $table->string('discount_type', 10);
            $table->unsignedBigInteger('discount_value');
            $table->unsignedBigInteger('max_discount')->nullable();
            $table->unsignedBigInteger('min_order')->default(0);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('customer_limit')->nullable();
            $table->unsignedInteger('redeemed_count')->default(0);
            $table->string('audience', 20)->default('all');
            $table->json('product_ids')->nullable();
            $table->json('category_ids')->nullable();
            $table->json('brand_ids')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('promotion_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('discount');
            $table->timestamp('created_at');
            $table->index(['promotion_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_redemptions');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('loyalty_ledger');
        Schema::dropIfExists('loyalty_tiers');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'checkout_key']);
            $table->dropColumn(['checkout_key', 'order_subtotal', 'discount_total', 'pricing_snapshot']);
        });
    }
};
