<?php

namespace App\Services\Tabita;

class Format
{
    public const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const BULAN_PENDEK = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public static function rupiah(float|int|string|null $nominal): string
    {
        return 'Rp' . number_format((float) $nominal, 0, ',', '.');
    }

    /** Indeks bulan absolut: tahun*12 + (bulan-1). */
    public static function ym(int $tahun, int $bulan): int
    {
        return $tahun * 12 + ($bulan - 1);
    }

    /** @return array{0:int,1:int} [tahun, bulan] */
    public static function fromYm(int $ym): array
    {
        return [intdiv($ym, 12), ($ym % 12) + 1];
    }

    public static function ymLabel(int $ym, bool $pendek = true): string
    {
        [$t, $b] = self::fromYm($ym);

        return ($pendek ? self::BULAN_PENDEK[$b] : self::BULAN[$b]) . ' ' . $t;
    }

    /** Label ringkas untuk daftar bulan: "Jan–Mar 2026, Mei 2026". */
    public static function rangeLabel(array $yms): string
    {
        sort($yms);
        $groups = [];
        $start = $prev = null;

        foreach ($yms as $ym) {
            if ($start === null) {
                $start = $prev = $ym;
                continue;
            }
            if ($ym === $prev + 1) {
                $prev = $ym;
                continue;
            }
            $groups[] = [$start, $prev];
            $start = $prev = $ym;
        }
        if ($start !== null) {
            $groups[] = [$start, $prev];
        }

        return implode(', ', array_map(function ($g) {
            if ($g[0] === $g[1]) {
                return self::ymLabel($g[0]);
            }
            [$t1, $b1] = self::fromYm($g[0]);
            [$t2, $b2] = self::fromYm($g[1]);

            return $t1 === $t2
                ? self::BULAN_PENDEK[$b1] . '–' . self::BULAN_PENDEK[$b2] . " {$t2}"
                : self::ymLabel($g[0]) . ' – ' . self::ymLabel($g[1]);
        }, $groups));
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $phone = ltrim(preg_replace('/[^0-9+]/', '', $phone), '+');

        return str_starts_with($phone, '0') ? '62' . substr($phone, 1) : $phone;
    }
}
