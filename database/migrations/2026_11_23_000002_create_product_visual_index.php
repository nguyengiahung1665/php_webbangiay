<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_visual_index', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_image_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source_path', 500);
            $table->char('digest', 64);
            $table->string('edges', 144);
            $table->string('colors', 64);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_visual_index');
    }
};
