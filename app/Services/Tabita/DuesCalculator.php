<?php

namespace App\Services\Tabita;

use App\Models\Tabita\Membership;
use App\Models\Tabita\Policy;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Menghitung kewajiban iuran dan status pembayaran per bulan.
 *
 * Status bulan:
 *  - luar    : di luar masa kepesertaan
 *  - lunas   : sudah dibayar (bulan berjalan / lampau)
 *  - dimuka  : sudah dibayar untuk bulan yang akan datang
 *  - tunggak : belum dibayar dan sudah jatuh tempo (bulan berjalan / lampau)
 *  - belum   : belum dibayar, belum jatuh tempo
 *
 * Membutuhkan relasi `periods` (dan `participants` untuk basis per orang) sudah dimuat;
 * bila belum, dimuat otomatis.
 */
class DuesCalculator
{
    /** Batas maksimal bayar di muka (bulan setelah bulan berjalan). */
    public const MAKS_BULAN_DI_MUKA = 60;

    private Collection $policies;
    private Carbon $today;

    public function __construct(?CarbonInterface $today = null, ?Collection $policies = null)
    {
        $this->today    = Carbon::instance($today ?? now())->startOfDay();
        $this->policies = $policies ?? Policy::activeOrdered();
    }

    public function today(): Carbon
    {
        return $this->today->copy();
    }

    public function currentYm(): int
    {
        return Format::ym($this->today->year, $this->today->month);
    }

    public function policyForYm(int $ym): ?Policy
    {
        [$t, $b] = Format::fromYm($ym);

        return Policy::resolveFrom($this->policies, Carbon::create($t, $b, 1));
    }

    public function policyForDate(CarbonInterface $date): ?Policy
    {
        return Policy::resolveFrom($this->policies, $date);
    }

    public function startYm(Membership $m): int
    {
        return Format::ym($m->tanggal_mulai->year, $m->tanggal_mulai->month);
    }

    public function endYm(Membership $m): ?int
    {
        if ($m->status === 'nonaktif' && $m->tanggal_nonaktif) {
            return Format::ym($m->tanggal_nonaktif->year, $m->tanggal_nonaktif->month);
        }

        return null;
    }

    public function isBillable(Membership $m, int $ym): bool
    {
        $end = $this->endYm($m);

        return $ym >= $this->startYm($m) && ($end === null || $ym <= $end);
    }

    /**
     * Penjelasan mengapa iuran satu bulan tidak dapat dihitung (null bila tidak ada masalah),
     * supaya petugas langsung tahu apa yang harus dibetulkan.
     */
    public function dueProblem(Membership $m, int $ym): ?string
    {
        $bulan  = Format::ymLabel($ym, false);
        $policy = $this->policyForYm($ym);

        if (! $policy) {
            [$t, $b] = Format::fromYm($ym);
            $paling  = $this->policies->sortBy('berlaku_mulai')->first();

            return "Belum ada kebijakan Tabita berstatus Berlaku yang mencakup {$bulan}. "
                . ($paling
                    ? "Kebijakan Berlaku paling awal (\"{$paling->nama}\") baru mulai {$paling->berlaku_mulai->format('d/m/Y')}. "
                    : 'Saat ini tidak ada kebijakan berstatus Berlaku (mungkin masih Draf). ')
                . 'Buka Tabita → Kebijakan dan pastikan ada kebijakan Berlaku dengan tanggal mulai paling lambat ' . Carbon::create($t, $b, 1)->format('d/m/Y') . '.';
        }

        $due = $this->dueFor($m, $ym);
        if ($due !== null && $due > 0) {
            return null;
        }

        if ($policy->tarifFor($m->kategori) <= 0) {
            $kategori = $m->kategori === 'klmtd' ? 'KLMTD' : 'reguler';

            return "Tarif {$kategori} pada kebijakan \"{$policy->nama}\" masih Rp0. Isi tarifnya di Tabita → Kebijakan.";
        }

        return "Kebijakan \"{$policy->nama}\" berbasis per orang, tetapi belum ada anggota keluarga yang tercatat sebagai peserta pada {$bulan}. "
            . 'Centang anggota peserta di form Peserta Tabita (tanggal mulai pesertanya paling lambat bulan tersebut).';
    }

    /** Iuran satu bulan; null bila tidak ada kebijakan berlaku untuk bulan itu. */
    public function dueFor(Membership $m, int $ym): ?float
    {
        $policy = $this->policyForYm($ym);

        if (! $policy) {
            return null;
        }

        $tarif = $policy->tarifFor($m->kategori);

        if (! $policy->isPerIndividu()) {
            return $tarif;
        }

        [$t, $b] = Format::fromYm($ym);
        $m->loadMissing('participants');
        $jumlah = $m->participants->filter(fn ($p) => $p->activeInMonth($t, $b))->count();

        return $tarif * $jumlah;
    }

    /** @return array<int, float> ym => nominal */
    public function paidMap(Membership $m): array
    {
        $m->loadMissing('periods');

        $map = [];
        foreach ($m->periods as $p) {
            $map[Format::ym($p->tahun, $p->bulan)] = (float) $p->nominal;
        }

        return $map;
    }

    public function monthStatus(Membership $m, int $ym, ?array $paid = null): string
    {
        $paid ??= $this->paidMap($m);

        if (isset($paid[$ym])) {
            return $ym > $this->currentYm() ? 'dimuka' : 'lunas';
        }

        if (! $this->isBillable($m, $ym)) {
            return 'luar';
        }

        return $ym <= $this->currentYm() ? 'tunggak' : 'belum';
    }

    /** @return array<int, string> bulan(1-12) => status */
    public function yearStatuses(Membership $m, int $tahun, ?array $paid = null): array
    {
        $paid ??= $this->paidMap($m);
        $out = [];

        for ($b = 1; $b <= 12; $b++) {
            $out[$b] = $this->monthStatus($m, Format::ym($tahun, $b), $paid);
        }

        return $out;
    }

    /** Bulan yang belum dibayar s.d. $uptoYm (default: bulan berjalan). @return int[] */
    public function unpaidMonths(Membership $m, ?int $uptoYm = null, ?array $paid = null): array
    {
        $paid ??= $this->paidMap($m);
        $upto = $uptoYm ?? $this->currentYm();
        $end  = $this->endYm($m);
        if ($end !== null) {
            $upto = min($upto, $end);
        }

        $out = [];
        for ($ym = $this->startYm($m); $ym <= $upto; $ym++) {
            if (! isset($paid[$ym])) {
                $out[] = $ym;
            }
        }

        return $out;
    }

    /** @return array{bulan:int, nominal:float, tanpa_kebijakan:int} */
    public function arrears(Membership $m, ?int $uptoYm = null, ?array $paid = null): array
    {
        $months  = $this->unpaidMonths($m, $uptoYm, $paid);
        $nominal = 0.0;
        $missing = 0;

        foreach ($months as $ym) {
            $due = $this->dueFor($m, $ym);
            $due === null ? $missing++ : $nominal += $due;
        }

        return ['bulan' => count($months), 'nominal' => $nominal, 'tanpa_kebijakan' => $missing];
    }

    /** Bulan terakhir yang lunas berurutan sejak awal kepesertaan; null bila bulan pertama belum lunas. */
    public function paidThroughYm(Membership $m, ?array $paid = null): ?int
    {
        $paid ??= $this->paidMap($m);
        $ym   = $this->startYm($m);

        if (! isset($paid[$ym])) {
            return null;
        }

        while (isset($paid[$ym + 1])) {
            $ym++;
        }

        return $ym;
    }

    public function advanceMonths(Membership $m, ?array $paid = null): int
    {
        $paid ??= $this->paidMap($m);
        $now  = $this->currentYm();

        return count(array_filter(array_keys($paid), fn ($ym) => $ym > $now));
    }

    /**
     * N bulan berikutnya yang harus dibayar, mulai dari tunggakan paling lama.
     *
     * @return int[]
     */
    public function nextPayableMonths(Membership $m, int $jumlah, ?array $paid = null): array
    {
        $paid ??= $this->paidMap($m);
        $limit = $this->currentYm() + self::MAKS_BULAN_DI_MUKA;
        $end   = $this->endYm($m);
        if ($end !== null) {
            $limit = min($limit, $end);
        }

        $out = [];
        for ($ym = $this->startYm($m); $ym <= $limit && count($out) < $jumlah; $ym++) {
            if (! isset($paid[$ym])) {
                $out[] = $ym;
            }
        }

        return $out;
    }

    /** Ringkasan untuk tampilan peserta. */
    public function summary(Membership $m): array
    {
        $paid    = $this->paidMap($m);
        $through = $this->paidThroughYm($m, $paid);
        $arrears = $this->arrears($m, null, $paid);

        return [
            'lunas_sampai'      => $through,
            'lunas_sampai_label'=> $through !== null ? Format::ymLabel($through) : 'Belum ada',
            'tunggakan_bulan'   => $arrears['bulan'],
            'tunggakan_nominal' => $arrears['nominal'],
            'tanpa_kebijakan'   => $arrears['tanpa_kebijakan'],
            'di_muka_bulan'     => $this->advanceMonths($m, $paid),
            'iuran_bulan_ini'   => $this->dueFor($m, $this->currentYm()),
        ];
    }
}
