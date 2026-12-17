<?php

namespace App\Services\Tabita;

use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    /**
     * Nomor dokumen berurutan per tahun, mis. TBT-2026-00001.
     * Harus dipanggil di dalam transaksi database (memakai lock).
     */
    public static function next(string $prefix, string $table, ?int $tahun = null, int $pad = 5, string $column = 'nomor'): string
    {
        $tahun ??= (int) now()->year;
        $base = "{$prefix}-{$tahun}-";

        $last = DB::table($table)
            ->where($column, 'like', $base . '%')
            ->lockForUpdate()
            ->orderByDesc($column)
            ->value($column);

        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base . str_pad((string) $next, $pad, '0', STR_PAD_LEFT);
    }
}
