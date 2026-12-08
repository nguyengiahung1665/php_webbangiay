<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('shop_delivered_at')->nullable();
            $table->foreignId('shop_delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('customer_received_at')->nullable();
            $table->foreignId('customer_received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 550)->nullable();
            $table->index(['status', 'completed_at']);
        });
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20);
            $table->string('action', 40);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
        Schema::table('orders', function (Blueprint $table) {
            foreach (['shop_delivered_by', 'customer_received_by', 'cancelled_by'] as $column) {
                $table->dropConstrainedForeignId($column);
            }
            $table->dropIndex(['status', 'completed_at']);
            $table->dropColumn(['shop_delivered_at', 'customer_received_at', 'completed_at', 'cancelled_at', 'cancellation_reason']);
        });
    }
};
