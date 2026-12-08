<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transfer_settings', function (Blueprint $table) {
            $table->char('vietqr_bin', 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bank_transfer_settings', function (Blueprint $table) {
            $table->dropColumn('vietqr_bin');
        });
    }
};
