<?php

namespace App\Models\Tabita;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu penerimaan (bernomor kwitansi) yang dialokasikan ke satu atau beberapa periode. */
#[Fillable([
    'nomor', 'tabita_membership_id', 'tabita_collection_id', 'tanggal_bayar', 'metode', 'cara',
    'total', 'periode_label', 'periode_snapshot', 'bukti_foto', 'catatan', 'user_id',
    'status', 'batal_status', 'batal_alasan', 'batal_diajukan_oleh', 'batal_diajukan_at',
    'batal_ditinjau_oleh', 'batal_ditinjau_at', 'batal_catatan',
])]
class Payment extends Model
{
    protected $table = 'tabita_payments';

    protected function casts(): array
    {
        return [
            'tanggal_bayar'     => 'date',
            'total'             => 'decimal:2',
            'periode_snapshot'  => 'array',
            'batal_diajukan_at' => 'datetime',
            'batal_ditinjau_at' => 'datetime',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'tabita_membership_id');
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'tabita_collection_id');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(PaymentPeriod::class, 'tabita_payment_id')->orderBy('tahun')->orderBy('bulan');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengajuBatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'batal_diajukan_oleh');
    }

    public function peninjauBatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'batal_ditinjau_oleh');
    }

    public function isSah(): bool
    {
        return $this->status === 'sah';
    }

    public function metodeLabel(): string
    {
        return match ($this->metode) {
            'transfer' => 'Transfer',
            'migrasi'  => 'Data lama (migrasi)',
            default    => 'Tunai',
        };
    }

    public function caraLabel(): string
    {
        return match ($this->cara) {
            'kolektif' => 'Kolektif',
            'migrasi'  => 'Migrasi',
            default    => 'Personal',
        };
    }
}
