<?php

namespace Tests\Feature\Tabita;

use App\Livewire\ManageFamilyMembers;
use App\Livewire\Tabita\Approvals;
use App\Livewire\Tabita\CashBook;
use App\Livewire\Tabita\ClaimManager;
use App\Livewire\Tabita\CollectivePayment;
use App\Livewire\Tabita\MembershipManager;
use App\Livewire\Tabita\PolicyManager;
use App\Livewire\Tabita\RecordPayment;
use App\Models\RolePermission;
use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Claim;
use App\Models\Tabita\Membership;
use App\Models\Tabita\Payment;
use App\Models\Tabita\PaymentPeriod;
use App\Models\Tabita\Policy;
use App\Enums\Role;
use App\Services\Tabita\ClaimService;
use App\Services\Tabita\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class TabitaPagesTest extends TestCase
{
    use RefreshDatabase, TabitaTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    private function seedData(): array
    {
        $admin  = $this->makeUser('admin');
        $m      = $this->makeMembership('2026-01-01');
        $member = $this->makeMember($m->family, 'Budi');
        $pay    = (new PaymentService())->record($m, 2, $this->payData(), $admin);
        (new ClaimService())->submit($m, $member, Carbon::parse('2026-06-01'), $admin);

        return compact('admin', 'm', 'member', 'pay');
    }

    public function test_all_tabita_pages_render_for_admin(): void
    {
        ['admin' => $admin, 'm' => $m, 'pay' => $pay] = $this->seedData();
        $this->actingAs($admin);

        foreach (['peserta', 'pembayaran', 'kolektif', 'riwayat', 'monitoring', 'klaim', 'persetujuan', 'kas', 'laporan', 'kebijakan'] as $page) {
            $this->get(route("tabita.{$page}"))->assertOk()->assertSee('Tabita', false);
        }

        $this->get(route('tabita.pembayaran', ['m' => $m->id]))->assertOk()->assertSee($m->nomor_anggota);
        $this->get(route('tabita.kwitansi', $pay))->assertOk()->assertSee($pay->nomor)->assertSee('Jan–Feb 2026');
        $this->get(route('keluarga.anggota', $m->family))->assertOk()->assertSee('Budi');
        $this->get(route('tabita.laporan.excel', ['tahun' => 2026, 'bulan' => 6]))->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=rekap-tabita-2026-06.xlsx');
    }

    public function test_menu_permissions_are_enforced(): void
    {
        $operator = $this->makeUser('operator');
        $this->actingAs($operator)->get(route('tabita.peserta'))->assertForbidden();
        $this->actingAs($operator)->get(route('tabita.kas'))->assertForbidden();

        RolePermission::syncMenusForRole(Role::Operator, ['tabita-iuran']);
        $this->actingAs($operator)->get(route('tabita.pembayaran'))->assertOk()->assertDontSee('Kebijakan</span>', false);
        $this->actingAs($operator)->get(route('tabita.kebijakan'))->assertForbidden();
    }

    public function test_register_member_with_legacy_data_then_pay_via_ui(): void
    {
        $admin  = $this->makeUser('admin');
        $family = $this->makeFamily('Keluarga Andreas');
        $this->makeMember($family, 'Andreas');
        $this->actingAs($admin);

        Livewire::test(MembershipManager::class)
            ->call('create')
            ->call('selectFamily', $family->id)
            ->set('tanggal_mulai', '2025-01-01')
            ->set('lunas_sampai', '2026-03')
            ->call('save')
            ->assertHasNoErrors();

        $m = Membership::where('family_id', $family->id)->firstOrFail();
        $this->assertSame(15, PaymentPeriod::where('tabita_membership_id', $m->id)->count());
        $this->assertSame(0, CashEntry::count());

        Livewire::test(RecordPayment::class)
            ->call('select', $m->id)
            ->call('setJumlah', 3)
            ->assertSee('Apr 2026')->assertSee('Rp30.000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(30000, CashEntry::saldo());
    }

    public function test_collective_payment_via_ui(): void
    {
        $admin = $this->makeUser('admin');
        $a = $this->makeMembership('2026-05-01');
        $this->actingAs($admin);

        Livewire::test(CollectivePayment::class)
            ->set('lingkunganId', '0')
            ->set('nama_penyetor', 'Bu Ketua')
            ->set("jumlah.{$a->id}", 2)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('kolektif', Payment::first()->cara);
    }

    public function test_claim_flow_via_ui_with_maker_checker(): void
    {
        $maker   = $this->makeUser('operator');
        $checker = $this->makeUser('admin');
        RolePermission::syncMenusForRole(Role::Operator, ['tabita-klaim']);
        $m      = $this->makeMembership('2025-01-01');
        $member = $this->makeMember($m->family, 'Yohanes');

        Livewire::actingAs($maker)->test(ClaimManager::class)
            ->call('openCreate')
            ->call('selectMembership', $m->id)
            ->set('memberId', (string) $member->id)
            ->set('tanggal_meninggal', '2026-06-01')
            ->assertSee('Perlu verifikasi')
            ->call('submit')
            ->assertHasNoErrors();

        $claim = Claim::firstOrFail();

        Livewire::actingAs($checker)->test(Approvals::class)
            ->call('reviewClaim', $claim->id, 'approve')
            ->assertSet('nominal', '4500000')
            ->call('submitClaim')
            ->assertHasErrors('claimNote') // perlu verifikasi → catatan wajib
            ->set('claimNote', 'Dicek dengan SK dan buku iuran')
            ->call('submitClaim')
            ->assertHasNoErrors();

        Livewire::actingAs($checker)->test(ClaimManager::class)
            ->call('openDetail', $claim->id)
            ->set('nama_penerima', 'Ahli waris')
            ->call('disburse')
            ->assertHasNoErrors();

        $this->assertSame('dicairkan', $claim->fresh()->status);
    }

    public function test_family_members_and_cash_and_policy_ui(): void
    {
        $admin  = $this->makeUser('admin');
        $family = $this->makeFamily();
        $this->actingAs($admin);

        Livewire::test(ManageFamilyMembers::class, ['family' => $family])
            ->call('create')->set('nama', 'Maria')->set('hubungan', 'Istri')->call('save')->assertHasNoErrors()
            ->set('alamat', 'Jl. Kenanga 1')->call('saveAlamat');
        $this->assertSame('Jl. Kenanga 1', $family->fresh()->alamat);
        $this->assertSame(1, $family->members()->count());

        Livewire::test(CashBook::class)
            ->call('openForm')->set('kategori', 'saldo_awal')->set('uraian', 'Saldo awal dari buku manual')->set('nominal', '20000000')
            ->call('save')->assertHasNoErrors()
            ->call('openForm')->set('kategori', 'saldo_awal')->set('uraian', 'Dobel')->set('nominal', '1')
            ->call('save')->assertHasErrors('kategori');
        $this->assertEquals(20000000, CashEntry::saldo());

        Livewire::test(PolicyManager::class)
            ->call('create')->set('nama', 'Usulan per orang')->set('basis', 'individu')
            ->set('tarif_reguler', '5000')->set('tarif_klmtd', '2500')->set('masa_tunggu_bulan', '12')
            ->set('komponen', [['nama' => 'Santunan', 'nominal' => '2000000']])
            ->call('save')->assertHasNoErrors()
            ->set('simPolicyId', (string) Policy::where('nama', 'Usulan per orang')->value('id'))
            ->set('simPeserta', '1600')->set('simPesertaKlmtd', '0')->set('simKematian', '4')
            ->assertSee('1.600 orang reguler');
        $this->assertSame('draf', Policy::where('nama', 'Usulan per orang')->value('status'));
    }

    public function test_berlaku_policy_is_locked_but_open_fields_stay_editable(): void
    {
        $this->actingAs($this->makeUser('admin'));
        $lama = Policy::where('status', 'berlaku')->firstOrFail();
        $this->assertTrue($lama->isLocked());

        // Status, tanggal mulai, dan tarif tidak bisa diubah.
        Livewire::test(PolicyManager::class)
            ->call('edit', $lama->id)->assertSee('Kebijakan ini terkunci')
            ->set('status', 'draf')->set('tarif_reguler', '20000')
            ->call('save')->assertHasErrors(['status', 'tarif_reguler']);
        Livewire::test(PolicyManager::class)
            ->call('edit', $lama->id)->set('berlaku_mulai', '2027-01-01')
            ->call('save')->assertHasErrors(['berlaku_mulai']);

        $lama->refresh();
        $this->assertSame('berlaku', $lama->status);
        $this->assertSame('2000-01-01', $lama->berlaku_mulai->toDateString());
        $this->assertEquals(10000, (float) $lama->tarif_reguler);

        // Keputusan rapat (masa tunggu, batas tunggakan) tetap bisa diisi.
        Livewire::test(PolicyManager::class)
            ->call('edit', $lama->id)->set('masa_tunggu_bulan', '6')->set('maks_tunggakan_bulan', '3')
            ->call('save')->assertHasNoErrors();
        $this->assertSame(6, $lama->fresh()->masa_tunggu_bulan);

        // Draf dan kebijakan berlaku yang belum mulai (tanpa pembayaran) masih bebas diubah.
        $baru = Policy::create(['nama' => 'Skema 2027', 'basis' => 'kk', 'tarif_reguler' => 15000, 'tarif_klmtd' => 7500, 'berlaku_mulai' => '2027-01-01', 'status' => 'berlaku']);
        $this->assertFalse($baru->isLocked());
        Livewire::test(PolicyManager::class)
            ->call('edit', $baru->id)->set('status', 'draf')->set('tarif_reguler', '12000')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('draf', $baru->fresh()->status);
    }
}
