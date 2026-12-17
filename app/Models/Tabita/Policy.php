<?php

namespace App\Models\Tabita;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Kebijakan Tabita bertanggal berlaku. Hanya kebijakan berstatus "berlaku" yang dipakai
 * untuk menghitung iuran & kelayakan klaim; "draf" dipakai untuk simulasi usulan.
 * Nilai null pada masa tunggu / batas tunggakan / santunan berarti "belum ditetapkan".
 */
#[Fillable([
    'nama', 'basis', 'tarif_reguler', 'tarif_klmtd', 'masa_tunggu_bulan',
    'maks_tunggakan_bulan', 'santunan_komponen', 'berlaku_mulai', 'status', 'catatan',
])]
class Policy extends Model
{
    protected $table = 'tabita_policies';

    protected function casts(): array
    {
        return [
            'tarif_reguler'        => 'decimal:2',
            'tarif_klmtd'          => 'decimal:2',
            'masa_tunggu_bulan'    => 'integer',
            'maks_tunggakan_bulan' => 'integer',
            'santunan_komponen'    => 'array',
            'berlaku_mulai'        => 'date',
        ];
    }

    public function isPerIndividu(): bool
    {
        return $this->basis === 'individu';
    }

    public function basisLabel(): string
    {
        return $this->isPerIndividu() ? 'Per orang' : 'Per KK';
    }

    public function tarifFor(string $kategori): float
    {
        return (float) ($kategori === 'klmtd' ? $this->tarif_klmtd : $this->tarif_reguler);
    }

    public function santunanTotal(): ?float
    {
        $komponen = $this->santunan_komponen ?? [];

        if (empty($komponen)) {
            return null;
        }

        return (float) array_sum(array_map(fn ($k) => (float) ($k['nominal'] ?? 0), $komponen));
    }

    /** Kebijakan "berlaku" untuk tanggal tertentu, dari koleksi yang sudah dimuat (urut berlaku_mulai desc). */
    public static function resolveFrom(iterable $policies, CarbonInterface $date): ?self
    {
        foreach ($policies as $policy) {
            if ($policy->status === 'berlaku' && $policy->berlaku_mulai->lte($date)) {
                return $policy;
            }
        }

        return null;
    }

    public static function activeOrdered()
    {
        return static::query()->where('status', 'berlaku')->orderByDesc('berlaku_mulai')->orderByDesc('id')->get();
    }
}
