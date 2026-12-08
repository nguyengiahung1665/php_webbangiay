<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('avatar_path')->nullable());
        Schema::table('loyalty_tiers', fn (Blueprint $table) => $table->boolean('is_vip')->default(false));
    }

    public function down(): void
    {
        Schema::table('loyalty_tiers', fn (Blueprint $table) => $table->dropColumn('is_vip'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar_path'));
    }
};
