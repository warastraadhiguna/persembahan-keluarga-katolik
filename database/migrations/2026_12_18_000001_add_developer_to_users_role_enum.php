<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','operator','bendahara','pimpinan','sekretariat','developer') NOT NULL DEFAULT 'operator'");
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::table('users')->where('role', 'developer')->update(['role' => 'admin', 'is_active' => false]);
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','operator','bendahara','pimpinan','sekretariat') NOT NULL DEFAULT 'operator'");
    }
};
