<?php

namespace App\Livewire;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Services\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ManageFamilyMembers extends Component
{
    public Family $family;

    public string $alamat = '';

    public bool $showForm = false;
    public ?int $editingId = null;
    public string $nama = '';
    public string $hubungan = '';
    public string $jenis_kelamin = '';
    public string $tanggal_lahir = '';
    public string $no_hp = '';
    public string $tanggal_meninggal = '';
    public string $catatan = '';

    public function mount(Family $family): void
    {
        $this->family = $family;
        $this->alamat = (string) $family->alamat;
    }

    public function saveAlamat(): void
    {
        $this->validate(['alamat' => ['nullable', 'string', 'max:255']]);
        $old = $this->family->alamat;
        $this->family->update(['alamat' => $this->alamat ?: null]);
        AuditLogger::log('family.address_updated', $this->family, "Mengubah alamat {$this->family->nama_kepala_keluarga}", ['alamat' => $old], ['alamat' => $this->alamat]);
        session()->flash('success', 'Alamat disimpan.');
    }

    public function create(): void
    {
        $this->reset(['editingId', 'nama', 'hubungan', 'jenis_kelamin', 'tanggal_lahir', 'no_hp', 'tanggal_meninggal', 'catatan']);
        if ($this->family->members()->count() === 0) {
            $this->nama     = $this->family->nama_kepala_keluarga;
            $this->hubungan = 'Kepala Keluarga';
            $this->no_hp    = (string) $this->family->no_hp;
        }
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $m = $this->family->members()->findOrFail($id);
        $this->editingId         = $m->id;
        $this->nama              = $m->nama;
        $this->hubungan          = (string) $m->hubungan;
        $this->jenis_kelamin     = (string) $m->jenis_kelamin;
        $this->tanggal_lahir     = (string) $m->tanggal_lahir?->toDateString();
        $this->no_hp             = (string) $m->no_hp;
        $this->tanggal_meninggal = (string) $m->tanggal_meninggal?->toDateString();
        $this->catatan           = (string) $m->catatan;
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'nama'              => ['required', 'string', 'max:100'],
            'hubungan'          => ['nullable', 'string', 'max:30'],
            'jenis_kelamin'     => ['nullable', Rule::in(['L', 'P'])],
            'tanggal_lahir'     => ['nullable', 'date', 'before_or_equal:today'],
            'no_hp'             => ['nullable', 'string', 'max:20'],
            'tanggal_meninggal' => ['nullable', 'date', 'before_or_equal:today'],
            'catatan'           => ['nullable', 'string', 'max:255'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
        ]);
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);

        if ($this->editingId) {
            $member = $this->family->members()->findOrFail($this->editingId);
            $old    = $member->only(array_keys($data));
            $member->update($data);
            AuditLogger::log('family_member.updated', $member, "Mengubah anggota keluarga {$member->nama}", $old, $data);
        } else {
            $member = $this->family->members()->create($data);
            AuditLogger::log('family_member.created', $member, "Menambah anggota keluarga {$member->nama} ({$this->family->nama_kepala_keluarga})", [], $data);
        }

        $this->showForm = false;
        session()->flash('success', 'Data anggota disimpan.');
    }

    public function delete(int $id): void
    {
        $member = $this->family->members()->withCount(['tabitaParticipations', 'tabitaClaims'])->findOrFail($id);

        if ($member->tabita_participations_count > 0 || $member->tabita_claims_count > 0) {
            session()->flash('error', "{$member->nama} sudah tercatat di Tabita (peserta/klaim) sehingga tidak dapat dihapus.");

            return;
        }

        AuditLogger::log('family_member.deleted', $member, "Menghapus anggota keluarga {$member->nama}", $member->toArray());
        $member->delete();
        session()->flash('success', 'Anggota dihapus.');
    }

    public function render()
    {
        return view('livewire.manage-family-members', [
            'members'    => $this->family->members()->withCount('tabitaParticipations')->get(),
            'membership' => $this->family->tabitaMembership,
        ]);
    }
}
