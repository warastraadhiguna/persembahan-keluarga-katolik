<?php

namespace App\Models\Tabita;

use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nomor', 'tabita_membership_id', 'family_member_id', 'tanggal_meninggal', 'nama_pelapor', 'hp_pelapor',
    'tabita_policy_id', 'kelayakan', 'hasil_pemeriksaan', 'nominal_hak', 'komponen', 'status', 'catatan',
    'diajukan_oleh', 'nominal_disetujui', 'ditinjau_oleh', 'ditinjau_at', 'catatan_peninjau',
    'dicairkan_oleh', 'dicairkan_at', 'tanggal_cair', 'metode_cair', 'nama_penerima', 'bukti_cair',
])]
class Claim extends Model
{
    protected $table = 'tabita_claims';

    protected function casts(): array
    {
        return [
            'tanggal_meninggal' => 'date',
            'hasil_pemeriksaan' => 'array',
            'komponen'          => 'array',
            'nominal_hak'       => 'decimal:2',
            'nominal_disetujui' => 'decimal:2',
            'ditinjau_at'       => 'datetime',
            'dicairkan_at'      => 'datetime',
            'tanggal_cair'      => 'date',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'tabita_membership_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'family_member_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class, 'tabita_policy_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function pencair(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicairkan_oleh');
    }

    public static function kelayakanLabel(string $kelayakan): string
    {
        return match ($kelayakan) {
            'layak'       => 'Layak',
            'tidak_layak' => 'Tidak layak',
            default       => 'Perlu verifikasi',
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'disetujui' => 'Disetujui',
            'ditolak'   => 'Ditolak',
            'dicairkan' => 'Dicairkan',
            default     => 'Diajukan',
        };
    }
}
