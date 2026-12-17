<?php

namespace App\Enums;

enum Role: string
{
    case Admin       = 'admin';
    case Operator    = 'operator';
    case Bendahara   = 'bendahara';
    case Pimpinan    = 'pimpinan';
    case Sekretariat = 'sekretariat';

    /**
     * Akun teknis: akses semua menu, tidak tampil di halaman Pengguna, tidak dapat dipilih
     * dari tampilan (dibuat lewat `php artisan app:developer`). Tetap tercatat di Log Audit
     * dan tidak boleh menyetujui klaim / pembatalan transaksi.
     */
    case Developer   = 'developer';

    public function label(): string
    {
        return match($this) {
            self::Admin       => 'Admin',
            self::Operator    => 'Operator',
            self::Bendahara   => 'Bendahara',
            self::Pimpinan    => 'Pimpinan Gereja',
            self::Sekretariat => 'Sekretariat',
            self::Developer   => 'Developer',
        };
    }

    /**
     * Daftar menu yang bisa diatur lewat halaman "Hak Akses Role" (di luar dashboard,
     * yang selalu bisa diakses semua role, dan role-permission, yang khusus admin).
     */
    public static function configurableMenus(): array
    {
        return [
            'pengguna'           => 'Pengguna',
            'keluarga'           => 'Umat / Keluarga',
            'persembahan'        => 'Persembahan',
            'laporan'            => 'Laporan',
            'audit'              => 'Log Audit',
            'wilayah-lingkungan' => 'Wilayah & Lingkungan',
            'gereja'             => 'Data Gereja',
            'nominal-presets'    => 'Preset Nominal',
            'persetujuan-void'   => 'Persetujuan Pembatalan',
            'pengaturan-cetak'   => 'Pengaturan Cetak',
            'tabita-peserta'     => 'Tabita: Peserta',
            'tabita-iuran'       => 'Tabita: Penerimaan Iuran',
            'tabita-monitoring'  => 'Tabita: Monitoring Iuran',
            'tabita-klaim'       => 'Tabita: Pengajuan Klaim',
            'tabita-persetujuan' => 'Tabita: Persetujuan (klaim & pembatalan)',
            'tabita-kas'         => 'Tabita: Kas & Pencairan',
            'tabita-laporan'     => 'Tabita: Laporan',
            'tabita-kebijakan'   => 'Tabita: Kebijakan',
        ];
    }

    /** Role yang bisa diatur hak aksesnya lewat halaman pengaturan (admin selalu akses penuh). */
    public static function configurableRoles(): array
    {
        return [self::Operator, self::Bendahara, self::Pimpinan, self::Sekretariat];
    }

    public function canAccess(string $menu): bool
    {
        if ($this === self::Admin || $this === self::Developer) {
            return true;
        }

        if ($menu === 'role-permission') {
            return false;
        }

        return in_array($menu, \App\Models\RolePermission::menusForRole($this), true);
    }

    public static function options(): array
    {
        return array_map(fn($r) => ['value' => $r->value, 'label' => $r->label()], self::assignable());
    }

    /** Role yang boleh dipilih lewat halaman Pengguna (tanpa Developer). */
    public static function assignable(): array
    {
        return array_values(array_filter(self::cases(), fn ($r) => $r !== self::Developer));
    }

    /** Boleh menyetujui/menolak klaim dan pembatalan transaksi (pemisahan fungsi). */
    public function canApproveTransactions(): bool
    {
        return $this !== self::Developer;
    }
}
