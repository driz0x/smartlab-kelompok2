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
        if (Schema::hasColumn('users', 'no_whatsapp')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('no_whatsapp', 25)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'no_whatsapp')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('no_whatsapp');
        });
    }
};
