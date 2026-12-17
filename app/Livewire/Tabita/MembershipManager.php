<?php

namespace App\Livewire\Tabita;

use App\Models\Family;
use App\Models\Lingkungan;
use App\Models\Tabita\Membership;
use App\Models\Tabita\Participant;
use App\Models\Wilayah;
use App\Services\AuditLogger;
use App\Services\Tabita\DuesCalculator;
use App\Services\Tabita\Format;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class MembershipManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterWilayah = '';
    public string $filterLingkungan = '';
    public string $filterStatus = 'aktif';
    public string $filterKategori = '';

    public bool $showForm = false;
    public ?int $editingId = null;

    // Pilih keluarga (hanya saat tambah)
    public string $familySearch = '';
    public ?int $familyId = null;

    public string $nomor_anggota = '';
    public string $tanggal_mulai = '';
    public string $kategori = 'reguler';
    public string $status = 'aktif';
    public string $tanggal_nonaktif = '';
    public string $alasan_nonaktif = '';
    public string $catatan = '';

    /** family_member_id yang diikutsertakan (basis per orang) */
    public array $peserta = [];
    public string $tanggal_perubahan_peserta = '';

    /** Data lama: lunas s.d. (format YYYY-MM) */
    public string $lunas_sampai = '';

    public function updating($name): void
    {
        if (in_array($name, ['search', 'filterWilayah', 'filterLingkungan', 'filterStatus', 'filterKategori'], true)) {
            $this->resetPage();
        }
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

    #[Computed]
    public function familyResults()
    {
        $term = trim($this->familySearch);
        if ($term === '' || $this->familyId) {
            return collect();
        }

        return Family::with('lingkungan')
            ->whereDoesntHave('tabitaMembership')
            ->where(fn ($q) => $q->where('nama_kepala_keluarga', 'like', "%{$term}%")
                ->orWhere('kode_keluarga', 'like', "%{$term}%")
                ->orWhere('no_hp', 'like', "%{$term}%"))
            ->orderBy('nama_kepala_keluarga')->limit(8)->get();
    }

    #[Computed]
    public function selectedFamily(): ?Family
    {
        return $this->familyId ? Family::with(['members', 'lingkungan'])->find($this->familyId) : null;
    }

    public function create(): void
    {
        $this->resetForm();
        $this->nomor_anggota = Membership::generateNomor();
        $this->tanggal_mulai = now()->toDateString();
        $this->tanggal_perubahan_peserta = now()->toDateString();
        $this->showForm = true;
    }

    public function selectFamily(int $id): void
    {
        $this->familyId     = $id;
        $this->familySearch = '';
        unset($this->selectedFamily);
    }

    public function edit(int $id): void
    {
        $this->resetForm();
        $m = Membership::with('participants')->findOrFail($id);

        $this->editingId        = $m->id;
        $this->familyId         = $m->family_id;
        $this->nomor_anggota    = $m->nomor_anggota;
        $this->tanggal_mulai    = $m->tanggal_mulai->toDateString();
        $this->kategori         = $m->kategori;
        $this->status           = $m->status;
        $this->tanggal_nonaktif = (string) $m->tanggal_nonaktif?->toDateString();
        $this->alasan_nonaktif  = (string) $m->alasan_nonaktif;
        $this->catatan          = (string) $m->catatan;
        $this->peserta          = $m->participants->whereNull('tanggal_selesai')->pluck('family_member_id')->map(fn ($v) => (string) $v)->all();
        $this->tanggal_perubahan_peserta = now()->toDateString();
        $this->showForm = true;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'familySearch', 'familyId', 'nomor_anggota', 'tanggal_mulai', 'kategori', 'status',
            'tanggal_nonaktif', 'alasan_nonaktif', 'catatan', 'peserta', 'tanggal_perubahan_peserta', 'lunas_sampai']);
        $this->resetErrorBag();
        unset($this->selectedFamily);
    }

    public function save(PaymentService $payments): void
    {
        $this->validate([
            'familyId'         => ['required', 'exists:families,id'],
            'nomor_anggota'    => ['required', 'string', 'max:30', Rule::unique('tabita_memberships', 'nomor_anggota')->ignore($this->editingId)],
            'tanggal_mulai'    => ['required', 'date'],
            'kategori'         => ['required', Rule::in(['reguler', 'klmtd'])],
            'status'           => ['required', Rule::in(['aktif', 'nonaktif'])],
            'tanggal_nonaktif' => ['nullable', 'required_if:status,nonaktif', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan_nonaktif'  => ['nullable', 'string', 'max:255'],
            'catatan'          => ['nullable', 'string', 'max:1000'],
            'peserta'          => ['array'],
            'tanggal_perubahan_peserta' => ['required', 'date'],
            'lunas_sampai'     => ['nullable', 'date_format:Y-m'],
        ], [
            'familyId.required'            => 'Pilih keluarga terlebih dahulu.',
            'tanggal_nonaktif.required_if' => 'Tanggal nonaktif wajib diisi.',
            'lunas_sampai.date_format'     => 'Format bulan tidak valid.',
        ]);

        if (! $this->editingId && Membership::where('family_id', $this->familyId)->exists()) {
            $this->addError('familyId', 'Keluarga ini sudah terdaftar sebagai peserta.');

            return;
        }

        try {
            DB::transaction(function () use ($payments) {
                $data = [
                    'family_id'        => $this->familyId,
                    'nomor_anggota'    => trim($this->nomor_anggota),
                    'tanggal_mulai'    => $this->tanggal_mulai,
                    'kategori'         => $this->kategori,
                    'status'           => $this->status,
                    'tanggal_nonaktif' => $this->status === 'nonaktif' ? $this->tanggal_nonaktif : null,
                    'alasan_nonaktif'  => $this->status === 'nonaktif' ? ($this->alasan_nonaktif ?: null) : null,
                    'catatan'          => $this->catatan ?: null,
                ];

                if ($this->editingId) {
                    $m   = Membership::findOrFail($this->editingId);
                    $old = $m->only(array_keys($data));
                    $m->update($data);
                    AuditLogger::log('tabita.membership.updated', $m, "Mengubah peserta Tabita {$m->nomor_anggota}", $old, $data);
                } else {
                    $m = Membership::create($data + ['created_by' => auth()->id()]);
                    AuditLogger::log('tabita.membership.created', $m, "Mendaftarkan peserta Tabita {$m->nomor_anggota}", [], $data);
                }

                $this->syncParticipants($m);

                if ($this->lunas_sampai) {
                    [$t, $b] = array_map('intval', explode('-', $this->lunas_sampai));
                    $payments->recordMigration($m->fresh(), Format::ym($t, $b), auth()->user());
                }
            });
        } catch (TabitaException $e) {
            $this->addError('lunas_sampai', $e->getMessage());

            return;
        }

        $this->showForm = false;
        session()->flash('success', 'Data peserta Tabita disimpan.');
    }

    /** Peserta individu: tambah = mulai pada tanggal perubahan, hapus = selesai pada tanggal perubahan. */
    private function syncParticipants(Membership $m): void
    {
        $tanggal  = $this->tanggal_perubahan_peserta;
        $selected = array_map('intval', $this->peserta);
        $memberIds = $m->family->members()->pluck('id')->all();
        $selected = array_values(array_intersect($selected, $memberIds));

        $existing = Participant::where('tabita_membership_id', $m->id)->get()->keyBy('family_member_id');

        foreach ($selected as $memberId) {
            $p = $existing->get($memberId);
            if (! $p) {
                Participant::create([
                    'tabita_membership_id' => $m->id,
                    'family_member_id'     => $memberId,
                    'tanggal_mulai'        => $this->editingId ? $tanggal : $this->tanggal_mulai,
                ]);
            } elseif ($p->tanggal_selesai !== null) {
                $p->update(['tanggal_selesai' => null]);
            }
        }

        foreach ($existing as $memberId => $p) {
            if (! in_array($memberId, $selected, true) && $p->tanggal_selesai === null) {
                $p->update(['tanggal_selesai' => $tanggal]);
            }
        }
    }

    public function render()
    {
        $calc = new DuesCalculator();

        $memberships = Membership::with(['family.lingkungan.wilayah', 'periods', 'participants'])
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterKategori, fn ($q) => $q->where('kategori', $this->filterKategori))
            ->when($this->filterLingkungan, fn ($q) => $q->whereHas('family', fn ($f) => $f->where('lingkungan_id', $this->filterLingkungan)))
            ->when(! $this->filterLingkungan && $this->filterWilayah, fn ($q) => $q->whereHas('family.lingkungan', fn ($l) => $l->where('wilayah_id', $this->filterWilayah)))
            ->when(trim($this->search) !== '', function ($q) {
                $term = trim($this->search);
                $q->where(fn ($w) => $w->where('nomor_anggota', 'like', "%{$term}%")
                    ->orWhereHas('family', fn ($f) => $f->where('nama_kepala_keluarga', 'like', "%{$term}%")
                        ->orWhere('kode_keluarga', 'like', "%{$term}%")->orWhere('no_hp', 'like', "%{$term}%"))
                    ->orWhereHas('family.members', fn ($fm) => $fm->where('nama', 'like', "%{$term}%")->orWhere('no_hp', 'like', "%{$term}%")));
            })
            ->orderBy('nomor_anggota')
            ->paginate(25);

        $individuAktif = (bool) $calc->policyForYm($calc->currentYm())?->isPerIndividu();

        return view('livewire.tabita.membership-manager', compact('memberships', 'calc', 'individuAktif'));
    }
}
