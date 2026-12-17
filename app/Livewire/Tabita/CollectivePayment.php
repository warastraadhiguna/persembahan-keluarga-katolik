<?php

namespace App\Livewire\Tabita;

use App\Models\Lingkungan;
use App\Models\Tabita\Collection;
use App\Models\Tabita\Membership;
use App\Services\Tabita\DuesCalculator;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

class CollectivePayment extends Component
{
    use WithFileUploads;

    public string $lingkunganId = '';
    public string $nama_penyetor = '';
    public string $tanggal_bayar = '';
    public string $metode = 'tunai';
    public string $catatan = '';
    public mixed $buktiFoto = null;

    /** membership_id => jumlah bulan */
    public array $jumlah = [];

    public ?int $lastCollectionId = null;

    public function mount(): void
    {
        $this->tanggal_bayar = now()->toDateString();
    }

    #[Computed]
    public function lingkungans()
    {
        return Lingkungan::with('wilayah')->orderBy('nama')->get();
    }

    #[Computed]
    public function memberships()
    {
        if ($this->lingkunganId === '') {
            return collect();
        }

        return Membership::with(['family', 'periods', 'participants'])
            ->where('status', 'aktif')
            ->whereHas('family', fn ($q) => $this->lingkunganId === '0'
                ? $q->whereNull('lingkungan_id')
                : $q->where('lingkungan_id', $this->lingkunganId))
            ->get()
            ->sortBy(fn ($m) => $m->family?->nama_kepala_keluarga)
            ->values();
    }

    #[Computed]
    public function previews(): array
    {
        $service = new PaymentService();
        $out = [];
        foreach ($this->memberships as $m) {
            $n = (int) ($this->jumlah[$m->id] ?? 0);
            if ($n > 0) {
                $out[$m->id] = $service->preview($m, $n);
            }
        }

        return $out;
    }

    #[Computed]
    public function lastCollection(): ?Collection
    {
        return $this->lastCollectionId ? Collection::find($this->lastCollectionId) : null;
    }

    public function updatedLingkunganId(): void
    {
        $this->jumlah = [];
        unset($this->memberships, $this->previews);
    }

    public function updatedJumlah(): void
    {
        unset($this->previews);
    }

    public function save(PaymentService $service): void
    {
        $this->validate([
            'lingkunganId'  => ['required'],
            'nama_penyetor' => ['required', 'string', 'max:100'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'metode'        => ['required', Rule::in(['tunai', 'transfer'])],
            'catatan'       => ['nullable', 'string', 'max:1000'],
            'buktiFoto'     => ['nullable', 'image', 'max:5120'],
            'jumlah.*'      => ['nullable', 'integer', 'min:0', 'max:120'],
        ], [
            'lingkunganId.required'  => 'Pilih lingkungan.',
            'nama_penyetor.required' => 'Nama penyetor wajib diisi.',
        ]);

        $errors = collect($this->previews)->filter(fn ($p) => $p['error'])->count();
        if ($errors) {
            session()->flash('error', "Ada {$errors} peserta yang tidak dapat diproses. Periksa baris bertanda merah.");

            return;
        }

        $bukti = $this->buktiFoto
            ? $this->buktiFoto->storeAs('tabita/bukti/' . now()->format('Y/m'), Str::uuid() . '.' . $this->buktiFoto->extension(), 'public')
            : null;

        try {
            $collection = $service->recordCollective(array_map('intval', $this->jumlah), [
                'lingkungan_id' => $this->lingkunganId === '0' ? null : (int) $this->lingkunganId,
                'nama_penyetor' => $this->nama_penyetor,
                'tanggal_bayar' => $this->tanggal_bayar,
                'metode'        => $this->metode,
                'bukti_foto'    => $bukti,
                'catatan'       => $this->catatan ?: null,
            ], auth()->user());
        } catch (TabitaException $e) {
            if ($bukti) {
                Storage::disk('public')->delete($bukti);
            }
            session()->flash('error', $e->getMessage());

            return;
        }

        $this->lastCollectionId = $collection->id;
        $this->jumlah = [];
        $this->reset(['catatan', 'buktiFoto']);
        unset($this->memberships, $this->previews);
        session()->flash('success', "Setoran {$collection->nomor} tersimpan ({$collection->payments()->count()} peserta).");
    }

    public function render()
    {
        return view('livewire.tabita.collective-payment', ['calc' => new DuesCalculator()]);
    }
}
