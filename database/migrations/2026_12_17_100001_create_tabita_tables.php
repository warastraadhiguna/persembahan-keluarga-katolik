<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Tabita (Rukun Kematian).
 *
 * Prinsip:
 * - Tarif, masa tunggu, dan santunan disimpan sebagai "kebijakan" bertanggal berlaku, bukan hardcode.
 * - Nominal iuran per periode disimpan (snapshot) saat dibayar, sehingga perubahan kebijakan
 *   tidak mengubah riwayat.
 * - Satu periode (bulan) hanya bisa dilunasi sekali per peserta (unique index).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabita_policies', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('basis', ['kk', 'individu']);
            $table->decimal('tarif_reguler', 12, 2);
            $table->decimal('tarif_klmtd', 12, 2);
            $table->unsignedSmallInteger('masa_tunggu_bulan')->nullable();
            $table->unsignedSmallInteger('maks_tunggakan_bulan')->nullable();
            $table->json('santunan_komponen')->nullable();
            $table->date('berlaku_mulai');
            $table->enum('status', ['draf', 'berlaku'])->default('draf');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['status', 'berlaku_mulai']);
        });

        Schema::create('tabita_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->unique()->constrained('families')->restrictOnDelete();
            $table->string('nomor_anggota', 30)->unique();
            $table->date('tanggal_mulai');
            $table->enum('kategori', ['reguler', 'klmtd'])->default('reguler');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->date('tanggal_nonaktif')->nullable();
            $table->string('alasan_nonaktif', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('tabita_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tabita_membership_id')->constrained('tabita_memberships')->cascadeOnDelete();
            $table->foreignId('family_member_id')->constrained('family_members')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->unique(['tabita_membership_id', 'family_member_id']);
        });

        Schema::create('tabita_collections', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique();
            $table->foreignId('lingkungan_id')->nullable()->constrained('lingkungans')->restrictOnDelete();
            $table->string('nama_penyetor', 100);
            $table->date('tanggal_bayar');
            $table->enum('metode', ['tunai', 'transfer']);
            $table->string('bukti_foto')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('tabita_payments', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique();
            $table->foreignId('tabita_membership_id')->constrained('tabita_memberships')->restrictOnDelete();
            $table->foreignId('tabita_collection_id')->nullable()->constrained('tabita_collections')->restrictOnDelete();
            $table->date('tanggal_bayar');
            $table->enum('metode', ['tunai', 'transfer', 'migrasi']);
            $table->enum('cara', ['personal', 'kolektif', 'migrasi']);
            $table->decimal('total', 14, 2);
            $table->string('periode_label', 100);
            $table->json('periode_snapshot')->nullable();
            $table->string('bukti_foto')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->enum('status', ['sah', 'batal'])->default('sah');
            $table->enum('batal_status', ['pending', 'approved', 'rejected'])->nullable();
            $table->text('batal_alasan')->nullable();
            $table->foreignId('batal_diajukan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('batal_diajukan_at')->nullable();
            $table->foreignId('batal_ditinjau_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('batal_ditinjau_at')->nullable();
            $table->string('batal_catatan', 500)->nullable();
            $table->timestamps();

            $table->index('tanggal_bayar');
            $table->index('batal_status');
        });

        Schema::create('tabita_payment_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tabita_payment_id')->constrained('tabita_payments')->cascadeOnDelete();
            $table->foreignId('tabita_membership_id')->constrained('tabita_memberships')->restrictOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->decimal('nominal', 12, 2);
            $table->foreignId('tabita_policy_id')->nullable()->constrained('tabita_policies')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['tabita_membership_id', 'tahun', 'bulan'], 'tabita_period_unique');
            $table->index(['tahun', 'bulan']);
        });

        Schema::create('tabita_claims', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique();
            $table->foreignId('tabita_membership_id')->constrained('tabita_memberships')->restrictOnDelete();
            $table->foreignId('family_member_id')->constrained('family_members')->restrictOnDelete();
            $table->date('tanggal_meninggal');
            $table->string('nama_pelapor', 100)->nullable();
            $table->string('hp_pelapor', 20)->nullable();
            $table->foreignId('tabita_policy_id')->nullable()->constrained('tabita_policies')->restrictOnDelete();
            $table->enum('kelayakan', ['layak', 'tidak_layak', 'perlu_verifikasi']);
            $table->json('hasil_pemeriksaan');
            $table->decimal('nominal_hak', 14, 2)->nullable();
            $table->json('komponen')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'dicairkan'])->default('diajukan');
            $table->text('catatan')->nullable();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();

            $table->decimal('nominal_disetujui', 14, 2)->nullable();
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('ditinjau_at')->nullable();
            $table->text('catatan_peninjau')->nullable();

            $table->foreignId('dicairkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('dicairkan_at')->nullable();
            $table->date('tanggal_cair')->nullable();
            $table->enum('metode_cair', ['tunai', 'transfer'])->nullable();
            $table->string('nama_penerima', 100)->nullable();
            $table->string('bukti_cair')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('tabita_cash_entries', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->string('kategori', 30);
            $table->string('uraian', 255);
            $table->decimal('nominal', 14, 2);
            $table->enum('metode', ['tunai', 'transfer'])->nullable();
            $table->string('source_type', 30)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->boolean('is_void')->default(false);
            $table->string('void_alasan', 255)->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index(['source_type', 'source_id']);
        });

        // Skema yang sedang berjalan. Nilai komponen santunan diambil dari mind map rapat
        // dan WAJIB dicocokkan dengan SK; masa tunggu & batas tunggakan sengaja dikosongkan
        // (belum ditetapkan) sehingga klaim ditandai "perlu verifikasi".
        DB::table('tabita_policies')->insert([
            'nama'                 => 'Skema Lama (per KK)',
            'basis'                => 'kk',
            'tarif_reguler'        => 10000,
            'tarif_klmtd'          => 5000,
            'masa_tunggu_bulan'    => null,
            'maks_tunggakan_bulan' => null,
            'santunan_komponen'    => json_encode([
                ['nama' => 'Peti dan kebutuhan kedukaan', 'nominal' => 2000000],
                ['nama' => 'Pemakaman (Faustina)', 'nominal' => 2000000],
                ['nama' => 'Santunan', 'nominal' => 500000],
            ]),
            'berlaku_mulai'        => '2000-01-01',
            'status'               => 'berlaku',
            'catatan'              => 'Skema yang sedang berjalan. Komponen santunan diambil dari mind map rapat dan perlu dicocokkan dengan SK. Masa tunggu dan batas tunggakan belum ditetapkan, sehingga klaim ditandai "perlu verifikasi".',
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tabita_cash_entries');
        Schema::dropIfExists('tabita_claims');
        Schema::dropIfExists('tabita_payment_periods');
        Schema::dropIfExists('tabita_payments');
        Schema::dropIfExists('tabita_collections');
        Schema::dropIfExists('tabita_participants');
        Schema::dropIfExists('tabita_memberships');
        Schema::dropIfExists('tabita_policies');
    }
};
