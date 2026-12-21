<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar index performa yang selaras dengan pola query aplikasi.
     *
     * @var array<string, array<int, array{0: string, 1: array<int, string>}>>
     */
    private array $indexes = [
        'peminjamans' => [
            ['peminjamans_status_tanggal_idx', ['status', 'tanggal_pinjam']],
            ['peminjamans_user_status_idx', ['user_id', 'status']],
            ['peminjamans_pc_status_tanggal_idx', ['pc_id', 'status', 'tanggal_pinjam']],
            ['peminjamans_created_at_idx', ['created_at']],
        ],
        'notifications' => [
            // Index (user_id, read_at) sudah dibuat pada migration create_notifications_table.
            ['notifications_user_created_idx', ['user_id', 'created_at']],
        ],
        'laporans' => [
            ['laporans_user_status_idx', ['user_id', 'status']],
            ['laporans_status_created_idx', ['status', 'created_at']],
            ['laporans_pc_idx', ['pc_id']],
        ],
        'activity_logs' => [
            // Index (target_tipe, target_id) sudah ada pada create_activity_logs_table.
            ['activity_logs_user_created_idx', ['user_id', 'created_at']],
            ['activity_logs_created_at_idx', ['created_at']],
        ],
        'pcs' => [
            ['pcs_status_idx', ['status']],
            ['pcs_kategori_idx', ['kategori']],
        ],
        'users' => [
            ['users_role_idx', ['role']],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $tableName => $definitions) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($definitions) {
                foreach ($definitions as [$name, $columns]) {
                    $table->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $tableName => $definitions) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($definitions) {
                foreach ($definitions as [$name]) {
                    $table->dropIndex($name);
                }
            });
        }
    }
};
