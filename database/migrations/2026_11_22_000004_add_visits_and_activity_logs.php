<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visitor_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('visitor_id')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device', 12);
            $table->timestamp('started_at')->index();
            $table->timestamp('last_seen_at')->index();
        });
        Schema::create('visitor_page_views', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('visit_id')->constrained('visitor_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path', 255);
            $table->char('path_hash', 40);
            $table->unsignedBigInteger('time_bucket');
            $table->timestamp('created_at')->index();
            $table->unique(['visit_id', 'path_hash', 'time_bucket'], 'visitor_views_dedupe');
        });
        foreach (['audit_logs', 'customer_activity'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->uuid('guest_id')->nullable();
                $table->string('actor_role', 12);
                $table->string('action', 60)->index();
                $table->string('resource_type', 30);
                $table->unsignedBigInteger('resource_id')->nullable();
                $table->uuid('request_id');
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_activity');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('visitor_page_views');
        Schema::dropIfExists('visitor_sessions');
    }
};
