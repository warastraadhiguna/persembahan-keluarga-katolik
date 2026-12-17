<?php

namespace App\Exports;

use App\Services\Tabita\Format;
use App\Services\Tabita\ReportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class TabitaRekapExport implements WithMultipleSheets
{
    public function __construct(private int $tahun, private int $bulan)
    {
    }

    public function sheets(): array
    {
        $report = new ReportService();
        $label  = Format::BULAN[$this->bulan] . ' ' . $this->tahun;

        $rekap = [
            ["Rekap Tabita {$label}"],
            ['Status iuran menurut periode yang dilunasi; penerimaan kas menurut tanggal bayar.'],
            [],
            ['Wilayah', 'Lingkungan', 'Peserta aktif', 'Sudah bayar', 'Belum bayar', 'Iuran periode ini (Rp)', 'Penerimaan kas bulan ini (Rp)'],
        ];
        foreach ($report->rekapLingkungan($this->tahun, $this->bulan) as $r) {
            $rekap[] = [$r['wilayah'], $r['lingkungan'], $r['peserta'], $r['sudah_bayar'], $r['belum_bayar'], $r['iuran_periode'], $r['penerimaan_kas']];
        }

        $tunggakan = [['No. Anggota', 'Kepala Keluarga', 'Wilayah', 'Lingkungan', 'Kategori', 'Lunas s.d.', 'Tunggakan (bulan)', 'Tunggakan (Rp)']];
        foreach ($report->tunggakan() as $t) {
            $m = $t['membership'];
            $tunggakan[] = [
                $m->nomor_anggota, $m->family?->nama_kepala_keluarga, $m->family?->lingkungan?->wilayah?->nama,
                $m->family?->lingkungan?->nama, $m->kategoriLabel(), $t['lunas_sampai'], $t['bulan'], $t['nominal'],
            ];
        }

        return [
            $this->sheet('Rekap ' . Format::BULAN_PENDEK[$this->bulan] . " {$this->tahun}", $rekap),
            $this->sheet('Tunggakan', $tunggakan),
        ];
    }

    private function sheet(string $title, array $rows): object
    {
        return new class($title, $rows) implements FromArray, WithTitle, ShouldAutoSize {
            public function __construct(private string $title, private array $rows)
            {
            }

            public function array(): array
            {
                return $this->rows;
            }

            public function title(): string
            {
                return $this->title;
            }
        };
    }
}
