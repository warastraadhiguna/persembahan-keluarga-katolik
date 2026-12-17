<?php

namespace App\Services\Tabita;

use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Claim;
use App\Models\Tabita\Membership;
use App\Models\Tabita\Payment;
use App\Models\Tabita\PaymentPeriod;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan Tabita. Dua sudut pandang dibedakan dengan tegas:
 *  - penerimaan kas  : menurut TANGGAL BAYAR (uang yang benar-benar masuk pada bulan itu)
 *  - status iuran    : menurut PERIODE yang dilunasi (siapa yang sudah membayar iuran bulan itu)
 */
class ReportService
{
    private DuesCalculator $calc;
    private ?Collection $memberships = null;

    public function __construct(?DuesCalculator $calc = null)
    {
        $this->calc = $calc ?? new DuesCalculator();
    }

    public function memberships(): Collection
    {
        return $this->memberships ??= Membership::with(['periods', 'participants', 'family.lingkungan.wilayah'])->get();
    }

    /** @return array<int, array> baris per lingkungan, diurutkan per wilayah */
    public function rekapLingkungan(int $tahun, int $bulan): array
    {
        $ym    = Format::ym($tahun, $bulan);
        $start = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $end   = $start->copy()->endOfMonth();

        $kas = Payment::query()
            ->where('status', 'sah')->where('cara', '!=', 'migrasi')
            ->whereBetween('tanggal_bayar', [$start->toDateString(), $end->toDateString()])
            ->get(['tabita_membership_id', 'total'])
            ->groupBy('tabita_membership_id')
            ->map(fn ($g) => (float) $g->sum('total'));

        $rows = [];
        foreach ($this->memberships() as $m) {
            $lingkungan = $m->family?->lingkungan;
            $key = $lingkungan?->id ?? 0;

            $rows[$key] ??= [
                'wilayah'        => $lingkungan?->wilayah?->nama ?? '—',
                'lingkungan'     => $lingkungan?->nama ?? 'Tanpa lingkungan',
                'peserta'        => 0,
                'sudah_bayar'    => 0,
                'belum_bayar'    => 0,
                'iuran_periode'  => 0.0,
                'penerimaan_kas' => 0.0,
            ];

            $rows[$key]['penerimaan_kas'] += $kas[$m->id] ?? 0;

            if (! $this->calc->isBillable($m, $ym)) {
                continue;
            }

            $paid = $this->calc->paidMap($m);
            $rows[$key]['peserta']++;
            if (isset($paid[$ym])) {
                $rows[$key]['sudah_bayar']++;
                $rows[$key]['iuran_periode'] += $paid[$ym];
            } else {
                $rows[$key]['belum_bayar']++;
            }
        }

        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => [$a['wilayah'], $a['lingkungan']] <=> [$b['wilayah'], $b['lingkungan']]);

        return $rows;
    }

    /** @return Collection<int, array{membership: Membership, bulan:int, nominal:float, lunas_sampai: ?string}> */
    public function tunggakan(int $minBulan = 1): Collection
    {
        return $this->memberships()
            ->map(function (Membership $m) {
                $paid = $this->calc->paidMap($m);
                $a    = $this->calc->arrears($m, null, $paid);
                $thr  = $this->calc->paidThroughYm($m, $paid);

                return [
                    'membership'   => $m,
                    'bulan'        => $a['bulan'],
                    'nominal'      => $a['nominal'],
                    'lunas_sampai' => $thr !== null ? Format::ymLabel($thr) : 'Belum ada',
                ];
            })
            ->filter(fn ($r) => $r['bulan'] >= $minBulan)
            ->sortByDesc('bulan')
            ->values();
    }

    public function ringkasan(): array
    {
        $now      = $this->calc->currentYm();
        $today    = $this->calc->today();
        $aktif    = $this->memberships()->filter(fn ($m) => $this->calc->isBillable($m, $now));
        $individu = $aktif->sum(fn ($m) => $m->participants->filter(fn ($p) => $p->activeOn($today))->count());
        $tunggak  = $this->tunggakan();

        [$t, $b] = Format::fromYm($now);
        $iuranDiMuka = (float) PaymentPeriod::query()
            ->where(fn ($q) => $q->where('tahun', '>', $t)->orWhere(fn ($q2) => $q2->where('tahun', $t)->where('bulan', '>', $b)))
            ->sum('nominal');

        $bulanIni = [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()];

        return [
            'saldo'               => CashEntry::saldo(),
            'peserta_aktif'       => $aktif->count(),
            'peserta_individu'    => $individu,
            'peserta_klmtd'       => $aktif->where('kategori', 'klmtd')->count(),
            'penerimaan_bulan_ini'=> (float) CashEntry::where('is_void', false)->where('kategori', 'iuran')->whereBetween('tanggal', $bulanIni)->sum('nominal'),
            'santunan_tahun_ini'  => (float) CashEntry::where('is_void', false)->where('kategori', 'santunan')->whereYear('tanggal', $today->year)->sum('nominal'),
            'klaim_menunggu'      => Claim::whereIn('status', ['diajukan', 'disetujui'])->count(),
            'batal_menunggu'      => Payment::where('batal_status', 'pending')->count(),
            'menunggak_peserta'   => $tunggak->count(),
            'menunggak_nominal'   => (float) $tunggak->sum('nominal'),
            'iuran_di_muka'       => $iuranDiMuka,
        ];
    }

    /**
     * Indikator keberlangsungan dana: rata-rata 12 bulan terakhir (tidak termasuk bulan berjalan).
     * Ini gambaran kasar untuk diskusi pengurus, bukan proyeksi aktuaria.
     */
    public function keberlangsungan(): array
    {
        $today = $this->calc->today();
        $from  = $today->copy()->startOfMonth()->subMonths(12)->toDateString();
        $to    = $today->copy()->startOfMonth()->subDay()->toDateString();

        $iuran    = (float) CashEntry::where('is_void', false)->where('kategori', 'iuran')->whereBetween('tanggal', [$from, $to])->sum('nominal');
        $santunan = (float) CashEntry::where('is_void', false)->where('kategori', 'santunan')->whereBetween('tanggal', [$from, $to])->sum('nominal');
        $klaim    = Claim::where('status', 'dicairkan')->whereBetween('tanggal_cair', [$from, $to])->count();

        $avgIuran    = $iuran / 12;
        $avgSantunan = $santunan / 12;
        $saldo       = CashEntry::saldo();
        $defisit     = $avgSantunan - $avgIuran;

        return [
            'rata_iuran'      => $avgIuran,
            'rata_santunan'   => $avgSantunan,
            'rata_klaim'      => $klaim / 12,
            'selisih'         => $avgIuran - $avgSantunan,
            'bulan_bertahan'  => $defisit > 0 ? (int) floor($saldo / $defisit) : null,
            'periode'         => Carbon::parse($from)->format('M Y') . ' – ' . Carbon::parse($to)->format('M Y'),
        ];
    }
}
