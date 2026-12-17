<?php

namespace App\Models;

use App\Models\Tabita\Claim;
use App\Models\Tabita\Participant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'family_id', 'nama', 'hubungan', 'jenis_kelamin', 'tanggal_lahir',
    'no_hp', 'tanggal_meninggal', 'catatan',
])]
class FamilyMember extends Model
{
    public const HUBUNGAN = ['Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Orang Tua', 'Mertua', 'Menantu', 'Cucu', 'Famili Lain'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir'     => 'date',
            'tanggal_meninggal' => 'date',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function tabitaParticipations(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function tabitaClaims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function isDeceased(): bool
    {
        return $this->tanggal_meninggal !== null;
    }
}
