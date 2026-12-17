<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel-tabel lama dibuat sebagai MyISAM (default server WAMP), sehingga foreign key
 * dari migration sebelumnya diabaikan diam-diam. Migration ini mengubah semua tabel
 * ke InnoDB lalu memasang foreign key yang belum ada. Aman dijalankan di server yang
 * sudah InnoDB: tabel yang sudah InnoDB dan FK yang sudah ada dilewati.
 */
return new class extends Migration
{
    /** [tabel, kolom, tabel referensi, aksi on delete] */
    private array $foreignKeys = [
        ['lingkungans',   'wilayah_id',     'wilayahs',     'restrict'],
        ['families',      'lingkungan_id',  'lingkungans',  'restrict'],
        ['void_requests', 'transaction_id', 'transactions', 'cascade'],
        ['void_requests', 'requested_by',   'users',        null],
        ['void_requests', 'reviewed_by',    'users',        null],
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $database = DB::getDatabaseName();

        $tables = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_TYPE', 'BASE TABLE')
            ->where('ENGINE', '<>', 'InnoDB')
            ->pluck('TABLE_NAME');

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE `{$table}` ENGINE=InnoDB");
        }

        foreach ($this->foreignKeys as [$table, $column, $references, $onDelete]) {
            $exists = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', $database)
                ->where('TABLE_NAME', $table)
                ->where('COLUMN_NAME', $column)
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();

            if ($exists) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($column, $references, $onDelete) {
                $fk = $blueprint->foreign($column)->references('id')->on($references);

                match ($onDelete) {
                    'restrict' => $fk->restrictOnDelete(),
                    'cascade'  => $fk->cascadeOnDelete(),
                    default    => null,
                };
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan ke MyISAM.
    }
};
