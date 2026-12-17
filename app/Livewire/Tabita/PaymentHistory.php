<?php

namespace App\Livewire\Tabita;

use App\Models\Tabita\Payment;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Livewire\Component;
use Livewire\WithPagination;

class PaymentHistory extends Component
{
    use WithPagination;

    public string $search = '';
    public string $dari = '';
    public string $sampai = '';
    public string $metode = '';
    public string $cara = '';
    public string $status = 'sah';

    public bool $showVoid = false;
    public ?int $voidingId = null;
    public string $alasan = '';

    public function mount(): void
    {
        $this->dari   = now()->startOfMonth()->toDateString();
        $this->sampai = now()->toDateString();
    }

    public function updating($name): void
    {
        if ($name !== 'alasan' && $name !== 'showVoid') {
            $this->resetPage();
        }
    }

    public function openVoid(int $id): void
    {
        $this->voidingId = $id;
        $this->alasan    = '';
        $this->resetErrorBag();
        $this->showVoid  = true;
    }

    public function requestVoid(PaymentService $service): void
    {
        $this->validate(['alasan' => ['required', 'string', 'min:5', 'max:1000']], ['alasan.required' => 'Alasan wajib diisi.', 'alasan.min' => 'Alasan terlalu singkat.']);

        try {
            $service->requestVoid(Payment::findOrFail($this->voidingId), $this->alasan, auth()->user());
        } catch (TabitaException $e) {
            $this->addError('alasan', $e->getMessage());

            return;
        }

        $this->showVoid = false;
        session()->flash('success', 'Pengajuan pembatalan dikirim dan menunggu persetujuan.');
    }

    private function query()
    {
        return Payment::query()
            ->with(['membership.family', 'petugas:id,name', 'collection:id,nomor'])
            ->when($this->dari, fn ($q) => $q->whereDate('tanggal_bayar', '>=', $this->dari))
            ->when($this->sampai, fn ($q) => $q->whereDate('tanggal_bayar', '<=', $this->sampai))
            ->when($this->metode, fn ($q) => $q->where('metode', $this->metode))
            ->when($this->cara, fn ($q) => $q->where('cara', $this->cara))
            ->when($this->status === 'pending', fn ($q) => $q->where('batal_status', 'pending'))
            ->when(in_array($this->status, ['sah', 'batal'], true), fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->search) !== '', function ($q) {
                $t = trim($this->search);
                $q->where(fn ($w) => $w->where('nomor', 'like', "%{$t}%")
                    ->orWhereHas('membership', fn ($m) => $m->where('nomor_anggota', 'like', "%{$t}%"))
                    ->orWhereHas('membership.family', fn ($f) => $f->where('nama_kepala_keluarga', 'like', "%{$t}%")));
            });
    }

    public function render()
    {
        return view('livewire.tabita.payment-history', [
            'payments' => $this->query()->orderByDesc('tanggal_bayar')->orderByDesc('id')->paginate(25),
            'total'    => (float) $this->query()->where('status', 'sah')->sum('total'),
        ]);
    }
}
