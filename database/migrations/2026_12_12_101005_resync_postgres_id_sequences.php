<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyelaraskan ulang sequence kolom id pada PostgreSQL dengan nilai id terbesar di setiap tabel.
 * Sequence tertinggal bila data disalin bersama id-nya (mis. dari SQLite ke Neon), sehingga
 * INSERT baru gagal karena duplikasi primary key.
 */
return new class extends Migration
{
    /**
     * Dijalankan tanpa transaksi agar kompatibel dengan connection pooler Neon (PgBouncer).
     */
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (! Schema::hasColumn($table, 'id')) {
                continue;
            }

            $quotedLiteral = "'".str_replace("'", "''", '"'.str_replace('"', '""', $table).'"')."'";
            $sequence = DB::selectOne("select pg_get_serial_sequence({$quotedLiteral}, 'id') as name")?->name;

            if ($sequence === null) {
                continue;
            }

            $quotedTable = '"'.str_replace('"', '""', $table).'"';
            $sequenceLiteral = "'".str_replace("'", "''", $sequence)."'";
            DB::select("select setval({$sequenceLiteral}::regclass, coalesce((select max(id) from {$quotedTable}), 0) + 1, false)");
        }
    }

    public function down(): void
    {
        //
    }
};
