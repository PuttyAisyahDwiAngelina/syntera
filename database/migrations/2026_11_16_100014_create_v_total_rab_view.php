<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_total_rab AS
            SELECT
                r.id_rab,
                r.id_kegiatan,
                r.versi,
                r.status,
                COALESCE(SUM(d.subtotal), 0) AS total_rab
            FROM pengajuan_rab r
            LEFT JOIN rincian_rab d ON d.id_rab = r.id_rab
            GROUP BY r.id_rab, r.id_kegiatan, r.versi, r.status
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_total_rab');
    }
};
