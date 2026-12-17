<?php

namespace App\Models\Tabita;

use App\Models\Family;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kepesertaan Tabita sebuah KK (unit penagihan). */
#[Fillable([
    'family_id', 'nomor_anggota', 'tanggal_mulai', 'kategori', 'status',
    'tanggal_nonaktif', 'alasan_nonaktif', 'catatan', 'created_by',
])]
class Membership extends Model
{
    protected $table = 'tabita_memberships';

    protected function casts(): array
    {
        return [
            'tanggal_mulai'    => 'date',
            'tanggal_nonaktif' => 'date',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class, 'tabita_membership_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'tabita_membership_id');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(PaymentPeriod::class, 'tabita_membership_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'tabita_membership_id');
    }

    public function kategoriLabel(): string
    {
        return $this->kategori === 'klmtd' ? 'KLMTD' : 'Reguler';
    }

    public static function generateNomor(): string
    {
        $last = static::query()->where('nomor_anggota', 'like', 'TBT-%')->orderByDesc('id')->value('nomor_anggota');
        $next = $last ? ((int) substr($last, 4)) + 1 : 1;

        do {
            $nomor = sprintf('TBT-%05d', $next++);
        } while (static::where('nomor_anggota', $nomor)->exists());

        return $nomor;
    }
}
