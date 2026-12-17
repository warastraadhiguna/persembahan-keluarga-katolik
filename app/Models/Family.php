<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'kode_keluarga', 'qr_token', 'nama_kepala_keluarga', 'no_kk',
    'status_ekonomi', 'jml_anggota', 'status_rumah', 'no_hp', 'alamat', 'lingkungan_id',
    'is_active',
])]
class Family extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'jml_anggota' => 'integer',
            'is_active'   => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Family $family) {
            if (empty($family->kode_keluarga)) {
                $family->kode_keluarga = self::generateKodeKeluarga($family->lingkungan_id);
            }
            if (empty($family->qr_token)) {
                $family->qr_token = self::generateQrToken();
            }
        });
    }

    public static function generateKodeKeluarga(?int $lingkunganId = null): string
    {
        if ($lingkunganId) {
            $lingkungan = Lingkungan::with('wilayah')->find($lingkunganId);
            if ($lingkungan?->kode && $lingkungan->wilayah?->kode) {
                return self::generateKodeForLingkungan($lingkungan);
            }
        }

        // Fallback ke format lama KK-XXXXX
        $last = self::query()
            ->where('kode_keluarga', 'like', 'KK-%')
            ->orderByDesc('id')
            ->value('kode_keluarga');

        $nextNumber = $last ? ((int) substr($last, 3)) + 1 : 1;
        $kode = sprintf('KK-%05d', $nextNumber);

        while (self::where('kode_keluarga', $kode)->exists()) {
            $nextNumber++;
            $kode = sprintf('KK-%05d', $nextNumber);
        }

        return $kode;
    }

    private static function generateKodeForLingkungan(Lingkungan $lingkungan): string
    {
        $prefix = $lingkungan->wilayah->kode . '.' . $lingkungan->kode . '.';

        $maxNN = self::where('lingkungan_id', $lingkungan->id)
            ->where('kode_keluarga', 'like', $prefix . '%')
            ->get()
            ->max(function ($f) use ($prefix) {
                $nn = substr($f->kode_keluarga, \strlen($prefix));
                return is_numeric($nn) ? (int) $nn : 0;
            }) ?? 0;

        $next = $maxNN + 1;
        $nn   = $next < 100 ? sprintf('%02d', $next) : (string) $next;
        $kode = $prefix . $nn;

        while (self::where('kode_keluarga', $kode)->exists()) {
            $next++;
            $nn   = $next < 100 ? sprintf('%02d', $next) : (string) $next;
            $kode = $prefix . $nn;
        }

        return $kode;
    }

    public static function generateQrToken(): string
    {
        do {
            $token = Str::random(32);
        } while (self::where('qr_token', $token)->exists());

        return $token;
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function lingkungan(): BelongsTo
    {
        return $this->belongsTo(Lingkungan::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class)->orderBy('id');
    }

    public function tabitaMembership(): HasOne
    {
        return $this->hasOne(\App\Models\Tabita\Membership::class);
    }

    /** No. KK ter-masking, hanya 4 digit terakhir tampil */
    public function getNoKkMaskedAttribute(): string
    {
        $noKk = (string) $this->no_kk;
        $length = strlen($noKk);

        if ($length <= 4) {
            return $noKk;
        }

        return str_repeat('*', $length - 4) . substr($noKk, -4);
    }
}
