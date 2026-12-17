<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->timestamp('pengingat_hampir_habis_at')->nullable()->after('alasan_penolakan');
            $table->timestamp('pengingat_habis_at')->nullable()->after('pengingat_hampir_habis_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->dropColumn(['pengingat_hampir_habis_at', 'pengingat_habis_at']);
        });
    }
};
