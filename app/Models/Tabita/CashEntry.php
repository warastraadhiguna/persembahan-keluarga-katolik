<?php

namespace App\Models\Tabita;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Buku kas Tabita. Entri dari pembayaran/klaim dibuat otomatis; entri lain dicatat manual. */
#[Fillable([
    'tanggal', 'jenis', 'kategori', 'uraian', 'nominal', 'metode',
    'source_type', 'source_id', 'is_void', 'void_alasan', 'user_id',
])]
class CashEntry extends Model
{
    protected $table = 'tabita_cash_entries';

    public const KATEGORI = [
        'iuran'      => 'Iuran',
        'santunan'   => 'Santunan kematian',
        'saldo_awal' => 'Saldo awal',
        'bunga_bank' => 'Bunga / jasa giro',
        'biaya_bank' => 'Biaya administrasi bank',
        'lainnya'    => 'Lainnya',
    ];

    /** Kategori yang boleh dicatat manual (iuran & santunan hanya otomatis). */
    public const KATEGORI_MANUAL = ['saldo_awal', 'bunga_bank', 'biaya_bank', 'lainnya'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
            'is_void' => 'boolean',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isManual(): bool
    {
        return $this->source_type === null;
    }

    public static function saldo(?\Carbon\CarbonInterface $sampai = null): float
    {
        $q = static::query()->where('is_void', false);

        if ($sampai) {
            $q->whereDate('tanggal', '<=', $sampai);
        }

        $masuk  = (clone $q)->where('jenis', 'masuk')->sum('nominal');
        $keluar = (clone $q)->where('jenis', 'keluar')->sum('nominal');

        return (float) $masuk - (float) $keluar;
    }
}
