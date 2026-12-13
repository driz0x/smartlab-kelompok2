<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $statuses = [
        'menunggu',
        'disetujui',
        'ditolak',
        'aktif',
        'selesai',
        'dibatalkan',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->timestamp('sop_disetujui_at')->nullable()->after('keperluan');
            $table->foreignId('reviewed_by')->nullable()->after('sop_disetujui_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('alasan_penolakan')->nullable()->after('reviewed_at');
        });

        $this->changeStatusColumn($this->statuses, 'menunggu');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('peminjamans')
            ->whereIn('status', ['menunggu', 'disetujui', 'ditolak'])
            ->update(['status' => 'aktif']);

        $this->changeStatusColumn(['aktif', 'selesai', 'dibatalkan'], 'aktif');

        Schema::table('peminjamans', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropColumn(['reviewed_by', 'sop_disetujui_at', 'reviewed_at', 'alasan_penolakan']);
        });
    }

    /**
     * Ubah nilai enum status pada PostgreSQL tanpa bergantung pada change() enum.
     */
    private function changeStatusColumn(array $statuses, string $default): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            Schema::table('peminjamans', function (Blueprint $table) use ($statuses, $default) {
                $table->enum('status', $statuses)->default($default)->change();
            });

            return;
        }

        $allowed = implode(', ', array_map(fn (string $status) => "'{$status}'", $statuses));

        DB::statement('ALTER TABLE peminjamans DROP CONSTRAINT IF EXISTS peminjamans_status_check');
        DB::statement('ALTER TABLE peminjamans ALTER COLUMN status TYPE varchar(255)');
        DB::statement("ALTER TABLE peminjamans ALTER COLUMN status SET DEFAULT '{$default}'");
        DB::statement(
            "ALTER TABLE peminjamans ADD CONSTRAINT peminjamans_status_check CHECK (status IN ({$allowed}))"
        );
    }
};
