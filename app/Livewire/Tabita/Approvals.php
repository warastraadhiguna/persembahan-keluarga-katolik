<?php

namespace App\Livewire\Tabita;

use App\Models\Tabita\Claim;
use App\Models\Tabita\Payment;
use App\Services\Tabita\ClaimService;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Approvals extends Component
{
    public string $tab = 'klaim';

    // Pembatalan pembayaran
    public bool $showVoidReview = false;
    public ?int $paymentId = null;
    public string $voidDecision = 'approve';
    public string $voidNote = '';

    // Klaim
    public bool $showClaimReview = false;
    public ?int $claimId = null;
    public string $claimDecision = 'approve';
    public string $nominal = '';
    public string $claimNote = '';

    #[Computed]
    public function pendingVoids()
    {
        return Payment::with(['membership.family', 'pengajuBatal:id,name', 'petugas:id,name'])
            ->where('batal_status', 'pending')->orderBy('batal_diajukan_at')->get();
    }

    #[Computed]
    public function pendingClaims()
    {
        return Claim::with(['membership.family.lingkungan', 'member', 'pengaju:id,name'])
            ->where('status', 'diajukan')->orderBy('created_at')->get();
    }

    #[Computed]
    public function reviewedClaim(): ?Claim
    {
        return $this->claimId ? Claim::with(['membership.family', 'member', 'pengaju:id,name', 'policy'])->find($this->claimId) : null;
    }

    public function reviewVoid(int $id, string $decision): void
    {
        $this->paymentId = $id;
        $this->voidDecision = $decision;
        $this->voidNote = '';
        $this->resetErrorBag();
        $this->showVoidReview = true;
    }

    public function submitVoid(PaymentService $service): void
    {
        if ($this->voidDecision === 'reject') {
            $this->validate(['voidNote' => ['required', 'string', 'max:500']], ['voidNote.required' => 'Alasan penolakan wajib diisi.']);
        }

        $payment = Payment::findOrFail($this->paymentId);
        try {
            $this->voidDecision === 'approve'
                ? $service->approveVoid($payment, auth()->user(), $this->voidNote ?: null)
                : $service->rejectVoid($payment, auth()->user(), $this->voidNote);
        } catch (TabitaException $e) {
            $this->addError('voidNote', $e->getMessage());

            return;
        }

        $this->showVoidReview = false;
        unset($this->pendingVoids);
        session()->flash('success', $this->voidDecision === 'approve' ? "Pembayaran {$payment->nomor} dibatalkan." : 'Pengajuan pembatalan ditolak.');
    }

    public function reviewClaim(int $id, string $decision): void
    {
        $this->claimId = $id;
        $this->claimDecision = $decision;
        $this->claimNote = '';
        $this->nominal = (string) (int) ($this->reviewedClaim?->nominal_hak ?? 0);
        $this->resetErrorBag();
        $this->showClaimReview = true;
    }

    public function submitClaim(ClaimService $service): void
    {
        $claim = Claim::findOrFail($this->claimId);

        try {
            if ($this->claimDecision === 'approve') {
                $this->validate(['nominal' => ['required', 'numeric', 'min:1']], ['nominal.required' => 'Nominal wajib diisi.']);
                $service->approve($claim, auth()->user(), (float) $this->nominal, $this->claimNote ?: null);
            } else {
                $this->validate(['claimNote' => ['required', 'string', 'max:1000']], ['claimNote.required' => 'Alasan penolakan wajib diisi.']);
                $service->reject($claim, auth()->user(), $this->claimNote);
            }
        } catch (TabitaException $e) {
            $this->addError('claimNote', $e->getMessage());

            return;
        }

        $this->showClaimReview = false;
        unset($this->pendingClaims);
        session()->flash('success', $this->claimDecision === 'approve' ? "Klaim {$claim->nomor} disetujui dan siap dicairkan." : "Klaim {$claim->nomor} ditolak.");
    }

    public function render()
    {
        return view('livewire.tabita.approvals');
    }
}
