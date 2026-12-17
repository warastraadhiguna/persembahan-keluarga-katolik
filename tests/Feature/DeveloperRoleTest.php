<?php

namespace Tests\Feature;

use App\Livewire\AuditLogViewer;
use App\Livewire\ManageUsers;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Tabita\ClaimService;
use App\Services\Tabita\PaymentService;
use App\Services\Tabita\TabitaException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Feature\Tabita\TabitaTestHelpers;
use Tests\TestCase;

class DeveloperRoleTest extends TestCase
{
    use RefreshDatabase, TabitaTestHelpers;

    public function test_developer_can_open_every_menu(): void
    {
        $dev = $this->makeUser('developer');
        $this->actingAs($dev);

        foreach (['pengguna', 'role-permission', 'backup', 'audit.log', 'tabita.kebijakan', 'tabita.kas', 'tabita.persetujuan'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_developer_is_hidden_and_untouchable_in_user_management(): void
    {
        $admin = $this->makeUser('admin');
        $dev   = User::factory()->create(['role' => 'developer', 'name' => 'Akun Rahasia', 'is_active' => true]);

        $component = Livewire::actingAs($admin)->test(ManageUsers::class)
            ->assertDontSee('Akun Rahasia')
            ->set('filterRole', 'developer')
            ->assertDontSee('Akun Rahasia');

        foreach (['openEdit', 'toggleActive', 'openResetPassword', 'confirmDelete'] as $action) {
            try {
                $component->call($action, $dev->id);
                $this->fail("{$action} seharusnya tidak menemukan akun developer");
            } catch (ModelNotFoundException) {
            }
        }

        // Tidak bisa memberi role developer lewat form
        Livewire::actingAs($admin)->test(ManageUsers::class)
            ->call('openCreate')->set('name', 'X')->set('email', 'x@contoh.test')->set('role', 'developer')
            ->call('save')->assertHasErrors('role');

        $this->assertTrue($dev->fresh()->is_active);
    }

    public function test_developer_cannot_approve_transactions(): void
    {
        Carbon::setTestNow('2026-06-15');
        $dev    = $this->makeUser('developer');
        $maker  = $this->makeUser('operator');
        $m      = $this->makeMembership('2026-01-01');
        $member = $this->makeMember($m->family);

        $claim = (new ClaimService())->submit($m, $member, Carbon::parse('2026-06-01'), $maker);
        $pay   = (new PaymentService())->record($m, 1, $this->payData(), $maker);
        (new PaymentService())->requestVoid($pay, 'Salah input', $maker);

        foreach ([
            fn () => (new ClaimService())->approve($claim, $dev, 4500000, 'cek'),
            fn () => (new ClaimService())->reject($claim, $dev, 'tolak'),
            fn () => (new PaymentService())->approveVoid($pay->fresh(), $dev),
            fn () => (new PaymentService())->rejectVoid($pay->fresh(), $dev, 'tolak'),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Developer seharusnya tidak boleh menyetujui/menolak');
            } catch (TabitaException) {
            }
        }

        $this->assertSame('diajukan', $claim->fresh()->status);
        $this->assertSame('pending', $pay->fresh()->batal_status);
    }

    public function test_developer_actions_are_labelled_in_audit_log(): void
    {
        $admin = $this->makeUser('admin');
        $dev   = User::factory()->create(['role' => 'developer', 'name' => 'Dev Satu', 'is_active' => true]);
        $this->actingAs($dev);
        AuditLogger::log('test.action', null, 'Perbaikan data');

        Livewire::actingAs($admin)->test(AuditLogViewer::class)
            ->assertSee('Dev Satu')
            ->assertSee('Developer');
    }

    public function test_artisan_command_creates_and_deactivates_developer(): void
    {
        $this->artisan('app:developer', ['email' => 'dev@contoh.test', '--name' => 'Pengembang'])
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertSuccessful();

        $dev = User::where('email', 'dev@contoh.test')->firstOrFail();
        $this->assertTrue($dev->isDeveloper());
        $this->assertNotNull($dev->email_verified_at);

        $this->artisan('app:developer', ['email' => 'dev@contoh.test', '--nonaktif' => true])->assertSuccessful();
        $this->assertFalse($dev->fresh()->is_active);

        $admin = $this->makeUser('admin');
        $this->artisan('app:developer', ['email' => $admin->email])->assertFailed();
        $this->assertSame('admin', $admin->fresh()->role->value);
    }
}
