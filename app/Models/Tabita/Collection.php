<?php

namespace App\Models\Tabita;

use App\Models\Lingkungan;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Setoran kolektif (mis. melalui ketua lingkungan) yang berisi banyak pembayaran peserta. */
#[Fillable(['nomor', 'lingkungan_id', 'nama_penyetor', 'tanggal_bayar', 'metode', 'bukti_foto', 'catatan', 'user_id'])]
class Collection extends Model
{
    protected $table = 'tabita_collections';

    protected function casts(): array
    {
        return ['tanggal_bayar' => 'date'];
    }

    public function lingkungan(): BelongsTo
    {
        return $this->belongsTo(Lingkungan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'tabita_collection_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
