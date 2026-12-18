<?php

namespace App\Livewire\Tabita;

use App\Models\Tabita\Membership;
use App\Models\Tabita\Participant;
use App\Models\Tabita\PaymentPeriod;
use App\Models\Tabita\Policy;
use App\Services\AuditLogger;
use App\Services\Tabita\DuesCalculator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class PolicyManager extends Component
{
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $nama = '';
    public string $basis = 'kk';
    public string $tarif_reguler = '';
    public string $tarif_klmtd = '';
    public string $masa_tunggu_bulan = '';
    public string $maks_tunggakan_bulan = '';
    public array $komponen = [];
    public string $berlaku_mulai = '';
    public string $status = 'draf';
    public string $catatan = '';

    // Simulasi
    public string $simPolicyId = '';
    public string $simPeserta = '';
    public string $simPesertaKlmtd = '';
    public string $simKematian = '2';

    public function mount(): void
    {
        $this->simPolicyId = (string) (Policy::orderByDesc('id')->value('id') ?? '');
        $aktif = Membership::where('status', 'aktif');
        $this->simPeserta = (string) (clone $aktif)->where('kategori', 'reguler')->count();
        $this->simPesertaKlmtd = (string) (clone $aktif)->where('kategori', 'klmtd')->count();
    }

    #[Computed]
    public function policies()
    {
        return Policy::orderByDesc('berlaku_mulai')->orderByDesc('id')->get();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->berlaku_mulai = now()->addMonth()->startOfMonth()->toDateString();
        $this->komponen = [['nama' => 'Santunan kedukaan', 'nominal' => '']];
        $this->showForm = true;
    }

    public function duplicate(int $id): void
    {
        $this->edit($id);
        $this->editingId = null;
        $this->nama .= ' (salinan)';
        $this->status = 'draf';
        $this->berlaku_mulai = now()->addMonth()->startOfMonth()->toDateString();
    }

    public function edit(int $id): void
    {
        $this->resetForm();
        $p = Policy::findOrFail($id);
        $this->editingId = $p->id;
        $this->nama = $p->nama;
        $this->basis = $p->basis;
        $this->tarif_reguler = (string) (int) $p->tarif_reguler;
        $this->tarif_klmtd = (string) (int) $p->tarif_klmtd;
        $this->masa_tunggu_bulan = (string) ($p->masa_tunggu_bulan ?? '');
        $this->maks_tunggakan_bulan = (string) ($p->maks_tunggakan_bulan ?? '');
        $this->komponen = array_map(fn ($k) => ['nama' => $k['nama'], 'nominal' => (string) (int) $k['nominal']], $p->santunan_komponen ?? []);
        $this->berlaku_mulai = $p->berlaku_mulai->toDateString();
        $this->status = $p->status;
        $this->catatan = (string) $p->catatan;
        $this->showForm = true;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'nama', 'basis', 'tarif_reguler', 'tarif_klmtd', 'masa_tunggu_bulan', 'maks_tunggakan_bulan', 'komponen', 'berlaku_mulai', 'status', 'catatan']);
        $this->resetErrorBag();
    }

    public function addKomponen(): void
    {
        $this->komponen[] = ['nama' => '', 'nominal' => ''];
    }

    public function removeKomponen(int $i): void
    {
        unset($this->komponen[$i]);
        $this->komponen = array_values($this->komponen);
    }

    public function save(): void
    {
        $this->validate([
            'nama'                 => ['required', 'string', 'max:100'],
            'basis'                => ['required', Rule::in(['kk', 'individu'])],
            'tarif_reguler'        => ['required', 'numeric', 'min:0'],
            'tarif_klmtd'          => ['required', 'numeric', 'min:0'],
            'masa_tunggu_bulan'    => ['nullable', 'integer', 'min:0', 'max:120'],
            'maks_tunggakan_bulan' => ['nullable', 'integer', 'min:0', 'max:120'],
            'komponen'             => ['array'],
            'komponen.*.nama'      => ['required', 'string', 'max:100'],
            'komponen.*.nominal'   => ['required', 'numeric', 'min:0'],
            'berlaku_mulai'        => ['required', 'date'],
            'status'               => ['required', Rule::in(['draf', 'berlaku'])],
            'catatan'              => ['nullable', 'string', 'max:2000'],
        ], [
            'komponen.*.nama.required'    => 'Nama komponen wajib diisi.',
            'komponen.*.nominal.required' => 'Nominal komponen wajib diisi.',
        ]);

        $data = [
            'nama'                 => $this->nama,
            'basis'                => $this->basis,
            'tarif_reguler'        => $this->tarif_reguler,
            'tarif_klmtd'          => $this->tarif_klmtd,
            'masa_tunggu_bulan'    => $this->masa_tunggu_bulan === '' ? null : (int) $this->masa_tunggu_bulan,
            'maks_tunggakan_bulan' => $this->maks_tunggakan_bulan === '' ? null : (int) $this->maks_tunggakan_bulan,
            'santunan_komponen'    => empty($this->komponen) ? null : array_map(fn ($k) => ['nama' => $k['nama'], 'nominal' => (float) $k['nominal']], $this->komponen),
            'berlaku_mulai'        => $this->berlaku_mulai,
            'status'               => $this->status,
            'catatan'              => $this->catatan ?: null,
        ];

        if ($this->editingId) {
            $p = Policy::findOrFail($this->editingId);

            if ($p->isLocked()) {
                $current = [
                    'status'        => $p->status,
                    'berlaku_mulai' => $p->berlaku_mulai->toDateString(),
                    'basis'         => $p->basis,
                    'tarif_reguler' => (float) $p->tarif_reguler,
                    'tarif_klmtd'   => (float) $p->tarif_klmtd,
                ];
                $incoming = [
                    'status'        => $data['status'],
                    'berlaku_mulai' => \Carbon\Carbon::parse($data['berlaku_mulai'])->toDateString(),
                    'basis'         => $data['basis'],
                    'tarif_reguler' => (float) $data['tarif_reguler'],
                    'tarif_klmtd'   => (float) $data['tarif_klmtd'],
                ];
                $changed = array_keys(array_diff_assoc($incoming, $current));

                if ($changed) {
                    foreach ($changed as $field) {
                        $this->addError($field, 'Terkunci: kebijakan ini sudah berlaku. Buat kebijakan baru (tombol "Salin jadi draf") dengan tanggal berlaku baru.');
                    }

                    return;
                }
            }

            $old = $p->only(array_keys($data));
            $p->update($data);
            AuditLogger::log('tabita.policy.updated', $p, "Mengubah kebijakan Tabita {$p->nama}", $old, $data);
        } else {
            $p = Policy::create($data);
            AuditLogger::log('tabita.policy.created', $p, "Membuat kebijakan Tabita {$p->nama} ({$p->status})", [], $data);
        }

        $this->showForm = false;
        unset($this->policies);
        session()->flash('success', 'Kebijakan disimpan.' . ($data['status'] === 'berlaku' ? ' Kebijakan ini dipakai untuk iuran mulai ' . \Carbon\Carbon::parse($data['berlaku_mulai'])->format('d/m/Y') . '.' : ''));
    }

    #[Computed]
    public function editingLocked(): bool
    {
        return $this->editingId ? (bool) Policy::find($this->editingId)?->isLocked() : false;
    }

    #[Computed]
    public function usage(): array
    {
        return PaymentPeriod::selectRaw('tabita_policy_id, count(*) as n')->groupBy('tabita_policy_id')->pluck('n', 'tabita_policy_id')->all();
    }

    #[Computed]
    public function simulation(): ?array
    {
        $p = $this->simPolicyId ? Policy::find($this->simPolicyId) : null;
        if (! $p) {
            return null;
        }
        $reg  = max(0, (int) $this->simPeserta);
        $klm  = max(0, (int) $this->simPesertaKlmtd);
        $mati = max(0, (float) str_replace(',', '.', $this->simKematian));

        $iuran    = $reg * (float) $p->tarif_reguler + $klm * (float) $p->tarif_klmtd;
        $santunan = $mati * (float) ($p->santunanTotal() ?? 0);
        $per      = $p->santunanTotal() ?: null;

        return [
            'policy'        => $p,
            'iuran_bulan'   => $iuran,
            'iuran_tahun'   => $iuran * 12,
            'santunan'      => $santunan,
            'selisih'       => $iuran - $santunan,
            'impas_peserta' => $per && $p->tarif_reguler > 0 ? (int) ceil($mati * $per / (float) $p->tarif_reguler) : null,
            'satuan'        => $p->isPerIndividu() ? 'orang' : 'KK',
        ];
    }

    public function render()
    {
        $current = (new DuesCalculator())->policyForYm((new DuesCalculator())->currentYm());

        return view('livewire.tabita.policy-manager', [
            'current'           => $current,
            'individuTerdaftar' => Participant::whereNull('tanggal_selesai')->count(),
        ]);
    }
}
