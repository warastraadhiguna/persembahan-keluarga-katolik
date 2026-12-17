<?php

namespace App\Livewire\Tabita;

use App\Models\Tabita\CashEntry;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CashBook extends Component
{
    public string $dari = '';
    public string $sampai = '';
    public bool $tampilkanBatal = false;

    public bool $showForm = false;
    public string $tanggal = '';
    public string $jenis = 'masuk';
    public string $kategori = 'saldo_awal';
    public string $uraian = '';
    public string $nominal = '';
    public string $metode = 'transfer';

    public bool $showVoid = false;
    public ?int $voidId = null;
    public string $voidAlasan = '';

    public function mount(): void
    {
        $this->dari   = now()->startOfMonth()->toDateString();
        $this->sampai = now()->endOfMonth()->toDateString();
    }

    public function openForm(): void
    {
        $this->reset(['jenis', 'kategori', 'uraian', 'nominal', 'metode']);
        $this->tanggal = now()->toDateString();
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function updatedKategori(): void
    {
        $this->jenis = match ($this->kategori) {
            'biaya_bank' => 'keluar',
            'saldo_awal', 'bunga_bank' => 'masuk',
            default => $this->jenis,
        };
    }

    public function save(): void
    {
        $data = $this->validate([
            'tanggal'  => ['required', 'date', 'before_or_equal:today'],
            'jenis'    => ['required', Rule::in(['masuk', 'keluar'])],
            'kategori' => ['required', Rule::in(CashEntry::KATEGORI_MANUAL)],
            'uraian'   => ['required', 'string', 'max:255'],
            'nominal'  => ['required', 'numeric', 'min:1'],
            'metode'   => ['nullable', Rule::in(['tunai', 'transfer'])],
        ], ['uraian.required' => 'Uraian wajib diisi.', 'nominal.required' => 'Nominal wajib diisi.']);

        if ($data['kategori'] === 'saldo_awal' && CashEntry::where('kategori', 'saldo_awal')->where('is_void', false)->exists()) {
            $this->addError('kategori', 'Saldo awal sudah pernah dicatat. Batalkan entri lama terlebih dahulu bila perlu dikoreksi.');

            return;
        }

        $entry = CashEntry::create($data + ['user_id' => auth()->id()]);
        AuditLogger::log('tabita.cash.created', $entry, "Mencatat kas {$data['jenis']} {$entry->uraian}", [], $data);

        $this->showForm = false;
        session()->flash('success', 'Entri kas dicatat.');
    }

    public function openVoid(int $id): void
    {
        $this->voidId = $id;
        $this->voidAlasan = '';
        $this->resetErrorBag();
        $this->showVoid = true;
    }

    public function voidEntry(): void
    {
        $this->validate(['voidAlasan' => ['required', 'string', 'max:255']], ['voidAlasan.required' => 'Alasan wajib diisi.']);

        $entry = CashEntry::findOrFail($this->voidId);
        if (! $entry->isManual()) {
            $this->addError('voidAlasan', 'Entri otomatis dibatalkan melalui pembatalan pembayaran / klaim.');

            return;
        }

        $entry->update(['is_void' => true, 'void_alasan' => $this->voidAlasan]);
        AuditLogger::log('tabita.cash.voided', $entry, "Membatalkan entri kas {$entry->uraian}", ['is_void' => false], ['is_void' => true, 'alasan' => $this->voidAlasan]);

        $this->showVoid = false;
        session()->flash('success', 'Entri kas dibatalkan.');
    }

    public function render()
    {
        $dari   = Carbon::parse($this->dari ?: now()->startOfMonth());
        $sampai = Carbon::parse($this->sampai ?: now());

        $saldoAwal = CashEntry::saldo($dari->copy()->subDay());

        $entries = CashEntry::with('petugas:id,name')
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->when(! $this->tampilkanBatal, fn ($q) => $q->where('is_void', false))
            ->orderBy('tanggal')->orderBy('id')
            ->get();

        $saldo = $saldoAwal;
        foreach ($entries as $e) {
            if (! $e->is_void) {
                $saldo += $e->jenis === 'masuk' ? (float) $e->nominal : -(float) $e->nominal;
            }
            $e->saldo_berjalan = $saldo;
        }

        $valid = $entries->where('is_void', false);

        return view('livewire.tabita.cash-book', [
            'entries'   => $entries,
            'saldoAwal' => $saldoAwal,
            'masuk'     => (float) $valid->where('jenis', 'masuk')->sum('nominal'),
            'keluar'    => (float) $valid->where('jenis', 'keluar')->sum('nominal'),
            'saldoAkhir'=> $saldo,
            'perMetode' => $valid->groupBy('metode')->map(fn ($g) => (float) $g->where('jenis', 'masuk')->sum('nominal') - (float) $g->where('jenis', 'keluar')->sum('nominal')),
        ]);
    }
}
