<?php

namespace App\Livewire\Tabita;

use App\Models\Lingkungan;
use App\Models\Tabita\Membership;
use App\Models\Wilayah;
use App\Services\Tabita\DuesCalculator;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class PaymentMonitor extends Component
{
    use WithPagination;

    public int $tahun;
    public string $search = '';
    public string $filterWilayah = '';
    public string $filterLingkungan = '';
    public string $filterPembayaran = '';
    public string $filterStatus = 'aktif';

    public function mount(): void
    {
        $this->tahun = (int) now()->year;
    }

    public function updating($name): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function wilayahs()
    {
        return Wilayah::orderBy('nama')->get();
    }

    #[Computed]
    public function lingkungans()
    {
        return Lingkungan::when($this->filterWilayah, fn ($q) => $q->where('wilayah_id', $this->filterWilayah))->orderBy('nama')->get();
    }

    public function render()
    {
        $calc = new DuesCalculator();

        $rows = Membership::with(['family.lingkungan.wilayah', 'periods', 'participants'])
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterLingkungan, fn ($q) => $q->whereHas('family', fn ($f) => $f->where('lingkungan_id', $this->filterLingkungan)))
            ->when(! $this->filterLingkungan && $this->filterWilayah, fn ($q) => $q->whereHas('family.lingkungan', fn ($l) => $l->where('wilayah_id', $this->filterWilayah)))
            ->when(trim($this->search) !== '', function ($q) {
                $t = trim($this->search);
                $q->where(fn ($w) => $w->where('nomor_anggota', 'like', "%{$t}%")
                    ->orWhereHas('family', fn ($f) => $f->where('nama_kepala_keluarga', 'like', "%{$t}%")->orWhere('no_hp', 'like', "%{$t}%")));
            })
            ->get()
            ->map(function (Membership $m) use ($calc) {
                $paid = $calc->paidMap($m);

                return [
                    'm'        => $m,
                    'statuses' => $calc->yearStatuses($m, $this->tahun, $paid),
                    'summary'  => $calc->summary($m),
                ];
            })
            ->filter(fn ($r) => match ($this->filterPembayaran) {
                'menunggak' => $r['summary']['tunggakan_bulan'] > 0,
                'lancar'    => $r['summary']['tunggakan_bulan'] === 0,
                'dimuka'    => $r['summary']['di_muka_bulan'] > 0,
                default     => true,
            })
            ->sortBy([
                fn ($a, $b) => strcmp((string) $a['m']->family?->lingkungan?->nama, (string) $b['m']->family?->lingkungan?->nama),
                fn ($a, $b) => strcmp((string) $a['m']->family?->nama_kepala_keluarga, (string) $b['m']->family?->nama_kepala_keluarga),
            ])
            ->values();

        $perPage = 30;
        $page    = $this->getPage();
        $paginator = new LengthAwarePaginator($rows->forPage($page, $perPage), $rows->count(), $perPage, $page);

        return view('livewire.tabita.payment-monitor', [
            'rows'      => $paginator,
            'jumlahTunggak' => $rows->where('summary.tunggakan_bulan', '>', 0)->count(),
            'total'     => $rows->count(),
        ]);
    }
}
