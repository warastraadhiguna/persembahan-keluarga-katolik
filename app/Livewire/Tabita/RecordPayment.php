<?php

namespace App\Livewire\Tabita;

use App\Models\ChurchSetting;
use App\Models\Family;
use App\Models\Tabita\Membership;
use App\Models\Tabita\Payment;
use App\Services\Tabita\DuesCalculator;
use App\Services\Tabita\Format;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class RecordPayment extends Component
{
    use WithFileUploads;

    #[Url(as: 'm')]
    public ?int $membershipId = null;

    public string $qrInput = '';
    public string $search = '';

    public int $jumlahBulan = 1;
    public string $tanggal_bayar = '';
    public string $metode = 'tunai';
    public string $catatan = '';
    public mixed $buktiFoto = null;

    public ?int $lastPaymentId = null;

    public function mount(): void
    {
        $this->tanggal_bayar = now()->toDateString();
    }

    #[Computed]
    public function membership(): ?Membership
    {
        return $this->membershipId
            ? Membership::with(['family.lingkungan.wilayah', 'periods', 'participants.member'])->find($this->membershipId)
            : null;
    }

    #[Computed]
    public function results()
    {
        $term = trim($this->search);
        if ($term === '' || $this->membershipId) {
            return collect();
        }

        return Membership::with('family.lingkungan')
            ->where(fn ($w) => $w->where('nomor_anggota', 'like', "%{$term}%")
                ->orWhereHas('family', fn ($f) => $f->where('nama_kepala_keluarga', 'like', "%{$term}%")
                    ->orWhere('kode_keluarga', 'like', "%{$term}%")->orWhere('no_hp', 'like', "%{$term}%"))
                ->orWhereHas('family.members', fn ($fm) => $fm->where('nama', 'like', "%{$term}%")->orWhere('no_hp', 'like', "%{$term}%")))
            ->limit(8)->get();
    }

    #[Computed]
    public function preview(): ?array
    {
        return $this->membership ? (new PaymentService())->preview($this->membership, max(1, $this->jumlahBulan)) : null;
    }

    #[Computed]
    public function lastPayment(): ?Payment
    {
        return $this->lastPaymentId ? Payment::with('membership.family')->find($this->lastPaymentId) : null;
    }

    public function lookupByToken(): void
    {
        $token = trim($this->qrInput);
        $this->qrInput = '';
        if ($token === '') {
            return;
        }

        $family = Family::where('qr_token', $token)->first();
        if (! $family) {
            $this->addError('qrInput', 'QR tidak dikenali.');

            return;
        }
        if (! $family->tabitaMembership) {
            $this->addError('qrInput', "{$family->nama_kepala_keluarga} belum terdaftar sebagai peserta Tabita.");

            return;
        }

        $this->select($family->tabitaMembership->id);
    }

    public function handleQrScanned(string $text): void
    {
        $this->qrInput = $text;
        $this->lookupByToken();
    }

    public function select(int $id): void
    {
        $this->membershipId = $id;
        $this->search = '';
        $this->jumlahBulan = 1;
        $this->resetErrorBag();
        unset($this->membership, $this->preview);
    }

    public function clear(): void
    {
        $this->membershipId = null;
        $this->reset(['jumlahBulan', 'catatan', 'buktiFoto']);
        $this->metode = 'tunai';
        unset($this->membership, $this->preview);
    }

    public function setJumlah(int $n): void
    {
        $this->jumlahBulan = max(1, min($n, 120));
        unset($this->preview);
    }

    public function updatedJumlahBulan(): void
    {
        $this->jumlahBulan = max(1, (int) $this->jumlahBulan);
        unset($this->preview);
    }

    public function save(PaymentService $service): void
    {
        $this->validate([
            'membershipId'  => ['required', 'exists:tabita_memberships,id'],
            'jumlahBulan'   => ['required', 'integer', 'min:1', 'max:120'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'metode'        => ['required', Rule::in(['tunai', 'transfer'])],
            'catatan'       => ['nullable', 'string', 'max:1000'],
            'buktiFoto'     => ['nullable', 'image', 'max:5120'],
        ], [
            'tanggal_bayar.before_or_equal' => 'Tanggal bayar tidak boleh di masa depan.',
            'buktiFoto.image'               => 'Bukti harus berupa gambar.',
        ]);

        $bukti = $this->buktiFoto
            ? $this->buktiFoto->storeAs('tabita/bukti/' . now()->format('Y/m'), Str::uuid() . '.' . $this->buktiFoto->extension(), 'public')
            : null;

        try {
            $payment = $service->record($this->membership, $this->jumlahBulan, [
                'tanggal_bayar' => $this->tanggal_bayar,
                'metode'        => $this->metode,
                'bukti_foto'    => $bukti,
                'catatan'       => $this->catatan ?: null,
            ], auth()->user());
        } catch (TabitaException $e) {
            if ($bukti) {
                Storage::disk('public')->delete($bukti);
            }
            $this->addError('jumlahBulan', $e->getMessage());

            return;
        }

        $this->lastPaymentId = $payment->id;
        session()->flash('success', "Iuran {$payment->membership->family?->nama_kepala_keluarga} tercatat dengan kwitansi {$payment->nomor}.");
        $this->clear();
    }

    public function waLink(Payment $p): ?string
    {
        $phone = Format::normalizePhone($p->membership?->family?->no_hp);
        if (! $phone) {
            return null;
        }
        $gereja = ChurchSetting::current()->nama;
        $pesan  = "Terima kasih, iuran Tabita {$p->membership->nomor_anggota} a.n. {$p->membership->family->nama_kepala_keluarga} "
            . "untuk periode {$p->periode_label} sebesar " . Format::rupiah($p->total)
            . " telah diterima pada " . $p->tanggal_bayar->format('d-m-Y') . " (kwitansi {$p->nomor})." . ($gereja ? " {$gereja}." : '');

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($pesan);
    }

    public function render()
    {
        $calc = new DuesCalculator();
        $tahun = (int) now()->year;

        return view('livewire.tabita.record-payment', compact('calc', 'tahun'));
    }
}
