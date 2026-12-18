<?php

namespace Tests\Feature\Tabita;

use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Membership;
use App\Models\Tabita\PaymentPeriod;
use App\Models\Tabita\Participant;
use App\Models\Tabita\Policy;
use App\Services\Tabita\DuesCalculator;
use App\Services\Tabita\Format;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DuesAndPaymentTest extends TestCase
{
    use RefreshDatabase, TabitaTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    private function fresh(Membership $m): Membership
    {
        return Membership::with(['periods', 'participants'])->find($m->id);
    }

    public function test_status_grid_arrears_and_paid_through(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-10');

        (new PaymentService())->record($m, 3, $this->payData(), $user);

        $calc = new DuesCalculator();
        $m    = $this->fresh($m);

        $this->assertSame(
            [1 => 'lunas', 2 => 'lunas', 3 => 'lunas', 4 => 'tunggak', 5 => 'tunggak', 6 => 'tunggak',
             7 => 'belum', 8 => 'belum', 9 => 'belum', 10 => 'belum', 11 => 'belum', 12 => 'belum'],
            $calc->yearStatuses($m, 2026)
        );
        $this->assertSame('luar', $calc->monthStatus($m, Format::ym(2025, 12)));

        $summary = $calc->summary($m);
        $this->assertSame(Format::ym(2026, 3), $summary['lunas_sampai']);
        $this->assertSame(3, $summary['tunggakan_bulan']);
        $this->assertEquals(30000, $summary['tunggakan_nominal']);
    }

    public function test_payment_settles_oldest_arrears_first_then_advance(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-10');
        $svc  = new PaymentService();

        $svc->record($m, 3, $this->payData(), $user);
        $p2 = $svc->record($m, 5, $this->payData(), $user);

        $this->assertSame('Apr–Agu 2026', $p2->periode_label);
        $this->assertEquals(50000, $p2->total);

        $calc = new DuesCalculator();
        $m    = $this->fresh($m);
        $this->assertSame('dimuka', $calc->monthStatus($m, Format::ym(2026, 7)));
        $this->assertSame(0, $calc->summary($m)['tunggakan_bulan']);
        $this->assertSame(2, $calc->summary($m)['di_muka_bulan']);

        // Kas mencatat tanggal bayar & total, terpisah dari periode
        $this->assertEquals(80000, CashEntry::where('kategori', 'iuran')->sum('nominal'));
        $this->assertNotSame($p2->nomor, PaymentPeriod::first()->payment->nomor);
    }

    public function test_klmtd_uses_reduced_tariff(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-01', 'klmtd');

        $p = (new PaymentService())->record($m, 2, $this->payData(), $user);

        $this->assertEquals(10000, $p->total);
    }

    public function test_policy_change_applies_from_effective_date_and_keeps_history(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-01');
        $svc  = new PaymentService();
        $svc->record($m, 3, $this->payData(), $user); // Jan–Mar dengan skema lama

        Policy::create([
            'nama' => 'Skema baru uji', 'basis' => 'individu', 'tarif_reguler' => 5000, 'tarif_klmtd' => 2500,
            'berlaku_mulai' => '2026-07-01', 'status' => 'berlaku',
        ]);
        foreach (['A', 'B', 'C'] as $nama) {
            Participant::create([
                'tabita_membership_id' => $m->id,
                'family_member_id'     => $this->makeMember($m->family, $nama)->id,
                'tanggal_mulai'        => '2026-07-01',
            ]);
        }

        $calc = new DuesCalculator();
        $m    = $this->fresh($m);
        $this->assertEquals(10000, $calc->dueFor($m, Format::ym(2026, 6)));
        $this->assertEquals(15000, $calc->dueFor($m, Format::ym(2026, 7)));

        $p = (new PaymentService(new DuesCalculator()))->record($m, 4, $this->payData(), $user); // Apr–Jul
        $this->assertEquals(10000 * 3 + 15000, $p->total);
        $this->assertEquals(10000, PaymentPeriod::where('tahun', 2026)->where('bulan', 1)->value('nominal'));
    }

    public function test_draft_policy_is_ignored(): void
    {
        Policy::create([
            'nama' => 'Usulan', 'basis' => 'kk', 'tarif_reguler' => 99999, 'tarif_klmtd' => 1,
            'berlaku_mulai' => '2026-01-01', 'status' => 'draf',
        ]);

        $m = $this->makeMembership('2026-01-01');
        $this->assertEquals(10000, (new DuesCalculator())->dueFor($m, Format::ym(2026, 2)));
    }

    public function test_same_period_cannot_be_recorded_twice(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-01');
        $p    = (new PaymentService())->record($m, 1, $this->payData(), $user);

        $this->expectException(QueryException::class);
        PaymentPeriod::create([
            'tabita_payment_id' => $p->id, 'tabita_membership_id' => $m->id,
            'tahun' => 2026, 'bulan' => 1, 'nominal' => 10000,
        ]);
    }

    public function test_void_requires_different_reviewer_and_frees_periods(): void
    {
        $maker   = $this->makeUser('bendahara');
        $checker = $this->makeUser('pimpinan');
        $m       = $this->makeMembership('2026-01-01');
        $svc     = new PaymentService();
        $p       = $svc->record($m, 2, $this->payData(), $maker);

        $svc->requestVoid($p, 'Salah input', $maker);

        try {
            $svc->approveVoid($p->fresh(), $maker);
            $this->fail('Pengaju tidak boleh menyetujui sendiri');
        } catch (TabitaException) {
        }

        $svc->approveVoid($p->fresh(), $checker);

        $p->refresh();
        $this->assertSame('batal', $p->status);
        $this->assertCount(2, $p->periode_snapshot);
        $this->assertSame(0, PaymentPeriod::count());
        $this->assertTrue(CashEntry::where('source_id', $p->id)->first()->is_void);
        $this->assertEquals(0, CashEntry::saldo());

        // Bulan bisa dibayar ulang
        $p2 = $svc->record($m, 1, $this->payData(), $maker);
        $this->assertSame('Jan 2026', $p2->periode_label);
    }

    public function test_inactive_membership_only_bills_until_inactive_date(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-01');
        $m->update(['status' => 'nonaktif', 'tanggal_nonaktif' => '2026-03-20']);

        $calc = new DuesCalculator();
        $this->assertSame(3, $calc->summary($this->fresh($m))['tunggakan_bulan']);

        $this->expectException(TabitaException::class);
        (new PaymentService())->record($m, 4, $this->payData(), $user);
    }

    public function test_migration_records_history_without_cash(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2025-11-01');

        $p = (new PaymentService())->recordMigration($m, Format::ym(2026, 4), $user);

        $this->assertSame('migrasi', $p->metode);
        $this->assertSame(6, PaymentPeriod::count());
        $this->assertSame(0, CashEntry::count());
        $this->assertSame(2, (new DuesCalculator())->summary($this->fresh($m))['tunggakan_bulan']);
    }

    public function test_collective_deposit_creates_one_receipt_per_member(): void
    {
        $user = $this->makeUser();
        $a    = $this->makeMembership('2026-01-01');
        $b    = $this->makeMembership('2026-01-01', 'klmtd');

        $c = (new PaymentService())->recordCollective([$a->id => 2, $b->id => 6], [
            'tanggal_bayar' => '2026-06-15', 'metode' => 'tunai', 'nama_penyetor' => 'Ketua Lingkungan',
        ], $user);

        $this->assertCount(2, $c->payments);
        $this->assertEquals(20000 + 30000, $c->payments->sum('total'));
        $this->assertTrue($c->payments->every(fn ($p) => $p->cara === 'kolektif'));
    }

    public function test_receipt_numbers_are_sequential_per_year(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-01');
        $svc  = new PaymentService();

        $this->assertSame('TBT-2026-00001', $svc->record($m, 1, $this->payData(), $user)->nomor);
        $this->assertSame('TBT-2026-00002', $svc->record($m, 1, $this->payData(), $user)->nomor);
    }
    public function test_problem_messages_explain_why_dues_cannot_be_computed(): void
    {
        $user = $this->makeUser();
        $m    = $this->makeMembership('2026-01-01');

        // Kebijakan berlaku baru mulai Desember 2026 -> Januari 2026 tidak tercakup.
        Policy::query()->update(['berlaku_mulai' => '2026-12-01']);
        try {
            (new PaymentService())->recordMigration($this->fresh($m), Format::ym(2026, 11), $user);
            $this->fail('Seharusnya gagal');
        } catch (TabitaException $e) {
            $this->assertStringContainsString('mencakup Januari 2026', $e->getMessage());
            $this->assertStringContainsString('baru mulai 01/12/2026', $e->getMessage());
        }
        $this->assertSame(0, PaymentPeriod::count());

        // Semua kebijakan masih draf.
        Policy::query()->update(['status' => 'draf', 'berlaku_mulai' => '2000-01-01']);
        $this->assertStringContainsString('masih Draf', (new PaymentService())->preview($this->fresh($m), 1)['error']);

        // Tarif nol.
        Policy::query()->update(['status' => 'berlaku', 'tarif_reguler' => 0]);
        $this->assertStringContainsString('Tarif reguler', (new PaymentService())->preview($this->fresh($m), 1)['error']);

        // Per orang tanpa peserta individu.
        Policy::query()->update(['tarif_reguler' => 10000, 'basis' => 'individu']);
        $this->assertStringContainsString('berbasis per orang', (new PaymentService())->preview($this->fresh($m), 1)['error']);
    }
}
