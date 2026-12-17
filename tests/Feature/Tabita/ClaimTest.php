<?php

namespace Tests\Feature\Tabita;

use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Policy;
use App\Services\Tabita\ClaimService;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClaimTest extends TestCase
{
    use RefreshDatabase, TabitaTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    private function setRules(?int $masaTunggu, ?int $maksTunggakan): void
    {
        Policy::where('status', 'berlaku')->update([
            'masa_tunggu_bulan'    => $masaTunggu,
            'maks_tunggakan_bulan' => $maksTunggakan,
        ]);
    }

    private function checks(array $eval): array
    {
        return collect($eval['checks'])->pluck('hasil', 'key')->all();
    }

    public function test_undefined_rules_need_manual_verification(): void
    {
        $m      = $this->makeMembership('2025-01-01');
        $member = $this->makeMember($m->family);

        $eval = (new ClaimService())->evaluate($m, $member, Carbon::parse('2026-06-01'));

        $this->assertSame('perlu_verifikasi', $eval['kelayakan']);
        $this->assertSame('cek', $this->checks($eval)['masa_tunggu']);
        $this->assertEquals(4500000, $eval['nominal_hak']);
    }

    public function test_eligible_when_rules_met(): void
    {
        $this->setRules(6, 1);
        $user   = $this->makeUser();
        $m      = $this->makeMembership('2025-01-01');
        $member = $this->makeMember($m->family);
        (new PaymentService())->record($m, 17, ['tanggal_bayar' => '2026-05-01', 'metode' => 'tunai'], $user); // Jan 2025 – Mei 2026

        $eval = (new ClaimService())->evaluate($m->fresh(), $member, Carbon::parse('2026-06-10'));

        $this->assertSame('ok', $this->checks($eval)['iuran']); // tunggakan 1 bulan (Juni) masih dalam batas
        $this->assertSame('layak', $eval['kelayakan']);
    }

    public function test_waiting_period_and_arrears_make_claim_ineligible(): void
    {
        $this->setRules(12, 0);
        $m      = $this->makeMembership('2026-03-01');
        $member = $this->makeMember($m->family);

        $eval = (new ClaimService())->evaluate($m, $member, Carbon::parse('2026-06-01'));

        $this->assertSame('tidak_layak', $eval['kelayakan']);
        $this->assertSame('gagal', $this->checks($eval)['masa_tunggu']);
        $this->assertSame('gagal', $this->checks($eval)['iuran']);
    }

    public function test_person_outside_family_is_not_covered(): void
    {
        $m        = $this->makeMembership('2025-01-01');
        $stranger = $this->makeMember($this->makeFamily('Lain'));

        $eval = (new ClaimService())->evaluate($m, $stranger, Carbon::parse('2026-06-01'));

        $this->assertSame('gagal', $this->checks($eval)['tercakup']);
    }

    public function test_double_claim_is_rejected(): void
    {
        $user   = $this->makeUser();
        $m      = $this->makeMembership('2025-01-01');
        $member = $this->makeMember($m->family);
        $svc    = new ClaimService();

        $svc->submit($m, $member, Carbon::parse('2026-06-01'), $user);

        $this->expectException(TabitaException::class);
        $svc->submit($m, $member, Carbon::parse('2026-06-01'), $user);
    }

    public function test_approval_rules_and_disbursement(): void
    {
        $maker   = $this->makeUser('operator');
        $checker = $this->makeUser('pimpinan');
        $kasir   = $this->makeUser('bendahara');
        $m       = $this->makeMembership('2025-01-01');
        $member  = $this->makeMember($m->family);
        $svc     = new ClaimService();

        $claim = $svc->submit($m, $member, Carbon::parse('2026-06-01'), $maker);
        $this->assertSame('perlu_verifikasi', $claim->kelayakan);

        foreach ([
            fn () => $svc->approve($claim, $maker, 4500000, 'cek'),          // pengaju sendiri
            fn () => $svc->approve($claim, $checker, 4500000, null),         // perlu verifikasi tanpa catatan
            fn () => $svc->approve($claim, $checker, 5000000, 'sudah dicek'),// melebihi hak
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Seharusnya ditolak');
            } catch (TabitaException) {
            }
        }

        $svc->approve($claim, $checker, 4500000, 'Sudah dicocokkan dengan SK dan buku iuran manual');
        $this->assertSame('2026-06-01', $member->fresh()->tanggal_meninggal->toDateString());

        $svc->disburse($claim->fresh(), $kasir, [
            'tanggal_cair' => '2026-06-03', 'metode_cair' => 'transfer', 'nama_penerima' => 'Ahli waris',
        ]);

        $this->assertSame('dicairkan', $claim->fresh()->status);
        $this->assertEquals(-4500000, CashEntry::saldo());
    }
}
