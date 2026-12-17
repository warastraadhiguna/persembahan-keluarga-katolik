<?php

namespace App\Models\Tabita;

use App\Models\FamilyMember;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Individu dalam KK yang diikutsertakan (dipakai bila kebijakan berbasis per orang). */
#[Fillable(['tabita_membership_id', 'family_member_id', 'tanggal_mulai', 'tanggal_selesai'])]
class Participant extends Model
{
    protected $table = 'tabita_participants';

    protected function casts(): array
    {
        return [
            'tanggal_mulai'   => 'date',
            'tanggal_selesai' => 'date',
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

    public function activeOn(CarbonInterface $date): bool
    {
        return $this->tanggal_mulai->lte($date)
            && ($this->tanggal_selesai === null || $this->tanggal_selesai->gte($date));
    }

    /** Aktif minimal sebagian di bulan tersebut. */
    public function activeInMonth(int $tahun, int $bulan): bool
    {
        $start = \Carbon\Carbon::create($tahun, $bulan, 1)->startOfDay();
        $end   = $start->copy()->endOfMonth();

        return $this->tanggal_mulai->lte($end)
            && ($this->tanggal_selesai === null || $this->tanggal_selesai->gte($start));
    }
}
