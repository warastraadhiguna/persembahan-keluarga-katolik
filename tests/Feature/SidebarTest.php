<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\RolePermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tabita\TabitaTestHelpers;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase, TabitaTestHelpers;

    public function test_admin_sees_both_programs_as_separate_parent_menus(): void
    {
        $this->actingAs($this->makeUser('admin'));

        $html = $this->get(route('tabita.monitoring'))->assertOk()->getContent();

        $this->assertStringContainsString('Persembahan Keluarga', $html);
        $this->assertStringContainsString('Rukun kematian', $html);
        $this->assertStringContainsString('Data Umat', $html);
        // Program lama dan Tabita tampil berurutan sebagai dua induk terpisah
        $this->assertLessThan(strpos($html, 'Rukun kematian'), strpos($html, 'Persembahan Keluarga'));
        // Halaman aktif ditandai
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*<span class="flex-1">Monitoring Iuran/', $html);
    }

    public function test_parent_menu_only_shows_when_user_has_access(): void
    {
        $operator = $this->makeUser('operator');
        RolePermission::syncMenusForRole(Role::Operator, ['persembahan']);

        $html = $this->actingAs($operator)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('Pencatatan Persembahan', $html);
        $this->assertStringNotContainsString('Rukun kematian', $html);
        $this->assertStringNotContainsString('Rekap Bulanan', $html);
    }
}
