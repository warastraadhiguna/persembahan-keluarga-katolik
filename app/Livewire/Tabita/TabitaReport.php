<?php

namespace App\Livewire\Tabita;

use App\Services\Tabita\ReportService;
use Livewire\Component;

class TabitaReport extends Component
{
    public int $tahun;
    public int $bulan;

    public function mount(): void
    {
        $this->tahun = (int) now()->year;
        $this->bulan = (int) now()->month;
    }

    public function render()
    {
        $report = new ReportService();

        return view('livewire.tabita.tabita-report', [
            'ringkasan'       => $report->ringkasan(),
            'keberlangsungan' => $report->keberlangsungan(),
            'rekap'           => $report->rekapLingkungan($this->tahun, $this->bulan),
            'tunggakan'       => $report->tunggakan()->take(15),
        ]);
    }
}
