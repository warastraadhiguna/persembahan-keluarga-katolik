<?php

namespace Tests\Feature\Tabita;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Tabita\Membership;
use App\Models\User;

trait TabitaTestHelpers
{
    protected function makeUser(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    protected function makeFamily(string $nama = 'Keluarga Uji'): Family
    {
        return Family::create([
            'nama_kepala_keluarga' => $nama,
            'no_kk'                => (string) random_int(1000000000000000, 9999999999999999),
            'status_ekonomi'       => 'Sejahtera',
            'jml_anggota'          => 3,
        ]);
    }

    protected function makeMember(Family $family, string $nama = 'Anggota Uji'): FamilyMember
    {
        return FamilyMember::create(['family_id' => $family->id, 'nama' => $nama, 'hubungan' => 'Anak']);
    }

    protected function makeMembership(string $mulai = '2026-01-10', string $kategori = 'reguler', ?Family $family = null): Membership
    {
        $family ??= $this->makeFamily();

        return Membership::create([
            'family_id'     => $family->id,
            'nomor_anggota' => Membership::generateNomor(),
            'tanggal_mulai' => $mulai,
            'kategori'      => $kategori,
            'status'        => 'aktif',
        ]);
    }

    protected function payData(string $tanggal = '2026-06-15', string $metode = 'tunai'): array
    {
        return ['tanggal_bayar' => $tanggal, 'metode' => $metode];
    }
}
