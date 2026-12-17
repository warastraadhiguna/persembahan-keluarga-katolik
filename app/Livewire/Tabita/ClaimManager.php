<?php

namespace App\Livewire\Tabita;

use App\Models\FamilyMember;
use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Claim;
use App\Models\Tabita\Membership;
use App\Services\AuditLogger;
use App\Services\Tabita\ClaimService;
use App\Services\Tabita\TabitaException;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ClaimManager extends Component
{
    use WithFileUploads, WithPagination;

    public string $filterStatus = '';

    // Pengajuan
    public bool $showCreate = false;
    public string $search = '';
    public ?int $membershipId = null;
    public string $memberId = '';
    public string $newMemberName = '';
    public string $tanggal_meninggal = '';
    public string $nama_pelapor = '';
    public string $hp_pelapor = '';
    public string $catatan = '';

    // Detail & pencairan
    public bool $showDetail = false;
    public ?int $detailId = null;
    public string $tanggal_cair = '';
    public string $metode_cair = 'transfer';
    public string $nama_penerima = '';
    public mixed $buktiCair = null;

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function results()
    {
        $t = trim($this->search);
        if ($t === '' || $this->membershipId) {
            return collect();
        }

        return Membership::with('family.lingkungan')
            ->where(fn ($w) => $w->where('nomor_anggota', 'like', "%{$t}%")
                ->orWhereHas('family', fn ($f) => $f->where('nama_kepala_keluarga', 'like', "%{$t}%")->orWhere('no_hp', 'like', "%{$t}%"))
                ->orWhereHas('family.members', fn ($m) => $m->where('nama', 'like', "%{$t}%")->orWhere('no_hp', 'like', "%{$t}%")))
            ->limit(8)->get();
    }

    #[Computed]
    public function membership(): ?Membership
    {
        return $this->membershipId ? Membership::with(['family.members', 'family.lingkungan', 'periods', 'participants'])->find($this->membershipId) : null;
    }

    #[Computed]
    public function evaluation(): ?array
    {
        if (! $this->membership || ! $this->memberId || ! $this->tanggal_meninggal) {
            return null;
        }
        $member = $this->membership->family->members->firstWhere('id', (int) $this->memberId);
        if (! $member) {
            return null;
        }
        try {
            $date = Carbon::parse($this->tanggal_meninggal);
        } catch (\Throwable) {
            return null;
        }

        return (new ClaimService())->evaluate($this->membership, $member, $date);
    }

    #[Computed]
    public function detail(): ?Claim
    {
        return $this->detailId ? Claim::with(['membership.family.lingkungan', 'member', 'pengaju:id,name', 'peninjau:id,name', 'pencair:id,name', 'policy'])->find($this->detailId) : null;
    }

    public function openCreate(): void
    {
        $this->reset(['search', 'membershipId', 'memberId', 'newMemberName', 'nama_pelapor', 'hp_pelapor', 'catatan']);
        $this->tanggal_meninggal = now()->toDateString();
        $this->resetErrorBag();
        unset($this->membership, $this->evaluation);
        $this->showCreate = true;
    }

    public function selectMembership(int $id): void
    {
        $this->membershipId = $id;
        $this->search = '';
        $this->memberId = '';
        unset($this->membership, $this->evaluation);
    }

    public function updated($name): void
    {
        if (in_array($name, ['memberId', 'tanggal_meninggal'], true)) {
            unset($this->evaluation);
        }
    }

    public function addMember(): void
    {
        $this->validate(['newMemberName' => ['required', 'string', 'max:100']], ['newMemberName.required' => 'Isi nama almarhum/ah.']);
        $member = FamilyMember::create(['family_id' => $this->membership->family_id, 'nama' => trim($this->newMemberName)]);
        AuditLogger::log('family_member.created', $member, "Menambah anggota keluarga {$member->nama} saat pengajuan klaim");
        $this->newMemberName = '';
        $this->memberId = (string) $member->id;
        unset($this->membership, $this->evaluation);
    }

    public function submit(ClaimService $service): void
    {
        $this->validate([
            'membershipId'      => ['required', 'exists:tabita_memberships,id'],
            'memberId'          => ['required'],
            'tanggal_meninggal' => ['required', 'date', 'before_or_equal:today'],
            'nama_pelapor'      => ['nullable', 'string', 'max:100'],
            'hp_pelapor'        => ['nullable', 'string', 'max:20'],
            'catatan'           => ['nullable', 'string', 'max:1000'],
        ], [
            'membershipId.required' => 'Pilih peserta.',
            'memberId.required'     => 'Pilih almarhum/ah.',
        ]);

        $member = $this->membership->family->members->firstWhere('id', (int) $this->memberId);
        if (! $member) {
            $this->addError('memberId', 'Anggota keluarga tidak ditemukan.');

            return;
        }

        try {
            $claim = $service->submit($this->membership, $member, Carbon::parse($this->tanggal_meninggal), auth()->user(), [
                'nama_pelapor' => $this->nama_pelapor ?: null,
                'hp_pelapor'   => $this->hp_pelapor ?: null,
                'catatan'      => $this->catatan ?: null,
            ]);
        } catch (TabitaException $e) {
            $this->addError('memberId', $e->getMessage());

            return;
        }

        $this->showCreate = false;
        session()->flash('success', "Klaim {$claim->nomor} diajukan dan menunggu persetujuan.");
    }

    public function openDetail(int $id): void
    {
        $this->detailId = $id;
        $this->tanggal_cair = now()->toDateString();
        $this->metode_cair = 'transfer';
        $this->nama_penerima = (string) ($this->detail?->nama_pelapor ?? '');
        $this->buktiCair = null;
        $this->resetErrorBag();
        $this->showDetail = true;
    }

    public function disburse(ClaimService $service): void
    {
        abort_unless(auth()->user()->canAccessMenu('tabita-kas'), 403);

        $this->validate([
            'tanggal_cair'  => ['required', 'date', 'before_or_equal:today'],
            'metode_cair'   => ['required', Rule::in(['tunai', 'transfer'])],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'buktiCair'     => ['nullable', 'image', 'max:5120'],
        ], ['nama_penerima.required' => 'Nama penerima wajib diisi.']);

        $bukti = $this->buktiCair
            ? $this->buktiCair->storeAs('tabita/pencairan/' . now()->format('Y/m'), Str::uuid() . '.' . $this->buktiCair->extension(), 'public')
            : null;

        try {
            $service->disburse($this->detail, auth()->user(), [
                'tanggal_cair'  => $this->tanggal_cair,
                'metode_cair'   => $this->metode_cair,
                'nama_penerima' => $this->nama_penerima,
                'bukti_cair'    => $bukti,
            ]);
        } catch (TabitaException $e) {
            $this->addError('nama_penerima', $e->getMessage());

            return;
        }

        unset($this->detail);
        session()->flash('success', 'Santunan dicatat sebagai dicairkan dan masuk buku kas.');
        $this->showDetail = false;
    }

    public function render()
    {
        $claims = Claim::with(['membership.family.lingkungan', 'member', 'pengaju:id,name'])
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('livewire.tabita.claim-manager', [
            'claims' => $claims,
            'saldo'  => CashEntry::saldo(),
        ]);
    }
}
