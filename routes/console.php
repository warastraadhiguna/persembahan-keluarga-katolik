<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Akun developer: akses semua menu, tidak tampil di halaman Pengguna, tetap tercatat di Log Audit,
 * dan tidak dapat menyetujui klaim / pembatalan transaksi.
 *
 *   php artisan app:developer email@contoh.com --name="Nama"   (buat baru / ubah password)
 *   php artisan app:developer email@contoh.com --nonaktif      (nonaktifkan)
 */
Artisan::command('app:developer {email} {--name=Developer} {--nonaktif}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();

    if ($this->option('nonaktif')) {
        if (! $user || ! $user->isDeveloper()) {
            $this->error('Akun developer dengan email tersebut tidak ditemukan.');

            return 1;
        }
        $user->update(['is_active' => false]);
        $this->info("Akun developer {$email} dinonaktifkan.");

        return 0;
    }

    if ($user && ! $user->isDeveloper()) {
        $this->error("Email {$email} sudah dipakai pengguna biasa ({$user->role?->label()}). Gunakan email lain.");

        return 1;
    }

    $password = $this->secret('Password (minimal 8 karakter)');
    if (strlen((string) $password) < 8 || $password !== $this->secret('Ulangi password')) {
        $this->error('Password kurang dari 8 karakter atau konfirmasi tidak cocok.');

        return 1;
    }

    $user = \App\Models\User::updateOrCreate(['email' => $email], [
        'name'      => $user?->name ?? $this->option('name'),
        'password'  => $password,
        'role'      => \App\Enums\Role::Developer,
        'is_active' => true,
    ]);
    $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

    \App\Models\AuditLog::create([
        'user_id'     => $user->id,
        'action'      => 'user.developer_set',
        'subject_type'=> 'User',
        'subject_id'  => $user->id,
        'description' => "Akun developer {$email} dibuat/diperbarui lewat terminal",
    ]);

    $this->info("Akun developer {$email} siap dipakai.");

    return 0;
})->purpose('Buat / perbarui / nonaktifkan akun developer tersembunyi');
