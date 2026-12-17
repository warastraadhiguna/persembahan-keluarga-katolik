<?php

namespace App\Services\Tabita;

use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Collection;
use App\Models\Tabita\Membership;
use App\Models\Tabita\Payment;
use App\Models\Tabita\PaymentPeriod;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private ?DuesCalculator $calc = null)
    {
    }

    private function calc(): DuesCalculator
    {
        return $this->calc ??= new DuesCalculator();
    }

    /**
     * Pratinjau: bulan-bulan yang akan dilunasi beserta nominalnya.
     *
     * @return array{bulan: array<int, array{ym:int, label:string, nominal:?float, policy_id:?int}>, total: float, kurang: int, error: ?string}
     */
    public function preview(Membership $m, int $jumlahBulan): array
    {
        $calc   = $this->calc();
        $months = $calc->nextPayableMonths($m, max(0, $jumlahBulan));
        $rows   = [];
        $total  = 0.0;
        $error  = null;

        foreach ($months as $ym) {
            $nominal = $calc->dueFor($m, $ym);
            $policy  = $calc->policyForYm($ym);

            if ($nominal === null) {
                $error ??= 'Belum ada kebijakan Tabita yang berlaku untuk ' . Format::ymLabel($ym, false) . '.';
            } elseif ($nominal <= 0) {
                $error ??= 'Iuran ' . Format::ymLabel($ym, false) . ' bernilai Rp0 (belum ada peserta individu terdaftar untuk bulan tersebut).';
            } else {
                $total += $nominal;
            }

            $rows[] = ['ym' => $ym, 'label' => Format::ymLabel($ym), 'nominal' => $nominal, 'policy_id' => $policy?->id];
        }

        $kurang = $jumlahBulan - count($months);
        if ($kurang > 0 && $error === null) {
            $error = $m->status === 'nonaktif'
                ? 'Kepesertaan nonaktif: hanya bulan sebelum tanggal nonaktif yang dapat dibayar.'
                : 'Maksimal pembayaran di muka ' . DuesCalculator::MAKS_BULAN_DI_MUKA . ' bulan setelah bulan berjalan.';
        }

        return ['bulan' => $rows, 'total' => $total, 'kurang' => max(0, $kurang), 'error' => $error];
    }

    /**
     * Mencatat pembayaran satu peserta untuk N bulan (tunggakan terlama dilunasi lebih dulu).
     *
     * @param array{tanggal_bayar:string, metode:string, bukti_foto?:?string, catatan?:?string} $data
     */
    public function record(Membership $membership, int $jumlahBulan, array $data, User $user, ?Collection $collection = null): Payment
    {
        if ($jumlahBulan < 1) {
            throw new TabitaException('Jumlah bulan minimal 1.');
        }

        return DB::transaction(function () use ($membership, $jumlahBulan, $data, $user, $collection) {
            // Kunci baris peserta agar dua petugas tidak melunasi bulan yang sama bersamaan.
            $m = Membership::whereKey($membership->id)->lockForUpdate()->firstOrFail();
            $m->load(['periods', 'participants', 'family']);

            $preview = $this->preview($m, $jumlahBulan);
            if ($preview['error']) {
                throw new TabitaException($preview['error']);
            }

            $tanggal = Carbon::parse($data['tanggal_bayar']);
            $cara    = $collection ? 'kolektif' : 'personal';
            $yms     = array_column($preview['bulan'], 'ym');
            $label   = Format::rangeLabel($yms);

            $payment = Payment::create([
                'nomor'                => DocumentNumber::next('TBT', 'tabita_payments', $tanggal->year),
                'tabita_membership_id' => $m->id,
                'tabita_collection_id' => $collection?->id,
                'tanggal_bayar'        => $tanggal->toDateString(),
                'metode'               => $data['metode'],
                'cara'                 => $cara,
                'total'                => $preview['total'],
                'status'               => 'sah',
                'periode_label'        => $label,
                'periode_snapshot'     => $this->snapshot($preview['bulan']),
                'bukti_foto'           => $data['bukti_foto'] ?? null,
                'catatan'              => $data['catatan'] ?? null,
                'user_id'              => $user->id,
            ]);

            $this->createPeriods($payment, $m, $preview['bulan']);

            CashEntry::create([
                'tanggal'     => $tanggal->toDateString(),
                'jenis'       => 'masuk',
                'kategori'    => 'iuran',
                'uraian'      => "Iuran {$m->nomor_anggota} {$m->family?->nama_kepala_keluarga} ({$label})"
                    . ($collection ? " — setoran {$collection->nomor}" : ''),
                'nominal'     => $preview['total'],
                'metode'      => $data['metode'],
                'source_type' => 'payment',
                'source_id'   => $payment->id,
                'user_id'     => $user->id,
            ]);

            AuditLogger::log('tabita.payment.created', $payment,
                "Mencatat iuran Tabita {$payment->nomor} {$m->family?->nama_kepala_keluarga} ({$label})",
                [], ['total' => $preview['total'], 'periode' => $label, 'metode' => $data['metode'], 'cara' => $cara]);

            return $payment;
        });
    }

    /**
     * Setoran kolektif (mis. via ketua lingkungan).
     *
     * @param array<int,int> $rows membership_id => jumlah bulan
     */
    public function recordCollective(array $rows, array $data, User $user): Collection
    {
        $rows = array_filter($rows, fn ($n) => (int) $n > 0);

        if (empty($rows)) {
            throw new TabitaException('Belum ada peserta yang diisi jumlah bulannya.');
        }

        return DB::transaction(function () use ($rows, $data, $user) {
            $tanggal = Carbon::parse($data['tanggal_bayar']);

            $collection = Collection::create([
                'nomor'         => DocumentNumber::next('TBK', 'tabita_collections', $tanggal->year, 4),
                'lingkungan_id' => $data['lingkungan_id'] ?? null,
                'nama_penyetor' => $data['nama_penyetor'],
                'tanggal_bayar' => $tanggal->toDateString(),
                'metode'        => $data['metode'],
                'bukti_foto'    => $data['bukti_foto'] ?? null,
                'catatan'       => $data['catatan'] ?? null,
                'user_id'       => $user->id,
            ]);

            foreach ($rows as $membershipId => $jumlah) {
                $m = Membership::with('family')->findOrFail($membershipId);
                try {
                    $this->record($m, (int) $jumlah, [
                        'tanggal_bayar' => $data['tanggal_bayar'],
                        'metode'        => $data['metode'],
                    ], $user, $collection);
                } catch (TabitaException $e) {
                    throw new TabitaException("{$m->family?->nama_kepala_keluarga}: {$e->getMessage()}");
                }
            }

            AuditLogger::log('tabita.collection.created', $collection,
                "Mencatat setoran kolektif {$collection->nomor} dari {$collection->nama_penyetor} (" . count($rows) . ' peserta)');

            return $collection;
        });
    }

    /**
     * Mencatat pembayaran yang sudah terjadi sebelum aplikasi dipakai (dari catatan manual).
     * Tidak membuat entri kas, karena uangnya sudah termasuk dalam saldo awal.
     */
    public function recordMigration(Membership $membership, int $lunasSampaiYm, User $user, ?string $catatan = null): ?Payment
    {
        return DB::transaction(function () use ($membership, $lunasSampaiYm, $user, $catatan) {
            $m = Membership::whereKey($membership->id)->lockForUpdate()->firstOrFail();
            $m->load(['periods', 'participants', 'family']);

            $calc  = $this->calc();
            $paid  = $calc->paidMap($m);
            $rows  = [];
            $total = 0.0;

            for ($ym = $calc->startYm($m); $ym <= $lunasSampaiYm; $ym++) {
                if (isset($paid[$ym])) {
                    continue;
                }
                $nominal = $calc->dueFor($m, $ym);
                if ($nominal === null || $nominal <= 0) {
                    throw new TabitaException('Iuran ' . Format::ymLabel($ym, false) . ' tidak dapat dihitung (periksa kebijakan / peserta individu).');
                }
                $rows[] = ['ym' => $ym, 'label' => Format::ymLabel($ym), 'nominal' => $nominal, 'policy_id' => $calc->policyForYm($ym)?->id];
                $total += $nominal;
            }

            if (empty($rows)) {
                return null;
            }

            $label   = Format::rangeLabel(array_column($rows, 'ym'));
            $payment = Payment::create([
                'nomor'                => DocumentNumber::next('MIG', 'tabita_payments'),
                'tabita_membership_id' => $m->id,
                'tanggal_bayar'        => now()->toDateString(),
                'metode'               => 'migrasi',
                'cara'                 => 'migrasi',
                'total'                => $total,
                'status'               => 'sah',
                'periode_label'        => $label,
                'periode_snapshot'     => $this->snapshot($rows),
                'catatan'              => $catatan ?: 'Pembayaran sebelum aplikasi digunakan (dari catatan manual).',
                'user_id'              => $user->id,
            ]);

            $this->createPeriods($payment, $m, $rows);

            AuditLogger::log('tabita.payment.migrated', $payment,
                "Mencatat data lama Tabita {$m->nomor_anggota} {$m->family?->nama_kepala_keluarga}: lunas s.d. " . Format::ymLabel($lunasSampaiYm),
                [], ['periode' => $label, 'total' => $total]);

            return $payment;
        });
    }

    public function requestVoid(Payment $payment, string $alasan, User $user): void
    {
        if (! $payment->isSah()) {
            throw new TabitaException('Pembayaran ini sudah dibatalkan.');
        }
        if ($payment->batal_status === 'pending') {
            throw new TabitaException('Pembatalan pembayaran ini sedang menunggu persetujuan.');
        }

        $payment->update([
            'batal_status'        => 'pending',
            'batal_alasan'        => $alasan,
            'batal_diajukan_oleh' => $user->id,
            'batal_diajukan_at'   => now(),
            'batal_ditinjau_oleh' => null,
            'batal_ditinjau_at'   => null,
            'batal_catatan'       => null,
        ]);

        AuditLogger::log('tabita.payment.void_requested', $payment, "Mengajukan pembatalan {$payment->nomor}", [], ['alasan' => $alasan]);
    }

    public function approveVoid(Payment $payment, User $reviewer, ?string $catatan = null): void
    {
        DB::transaction(function () use ($payment, $reviewer, $catatan) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($p->batal_status !== 'pending') {
                throw new TabitaException('Pengajuan pembatalan tidak ditemukan atau sudah diproses.');
            }
            if (! $reviewer->canApproveTransactions()) {
                throw new TabitaException('Akun developer tidak dapat menyetujui pembatalan transaksi.');
            }
            if ((int) $p->batal_diajukan_oleh === (int) $reviewer->id) {
                throw new TabitaException('Pengajuan pembatalan tidak boleh disetujui oleh pengaju yang sama.');
            }

            // Periode dibebaskan agar bisa dibayar ulang; rinciannya tetap tersimpan di periode_snapshot.
            $p->periods()->delete();

            $p->update([
                'status'              => 'batal',
                'batal_status'        => 'approved',
                'batal_ditinjau_oleh' => $reviewer->id,
                'batal_ditinjau_at'   => now(),
                'batal_catatan'       => $catatan,
            ]);

            CashEntry::where('source_type', 'payment')->where('source_id', $p->id)
                ->update(['is_void' => true, 'void_alasan' => "Pembatalan {$p->nomor}: {$p->batal_alasan}"]);

            AuditLogger::log('tabita.payment.voided', $p, "Menyetujui pembatalan {$p->nomor} ({$p->periode_label})",
                ['status' => 'sah'], ['status' => 'batal', 'alasan' => $p->batal_alasan]);
        });
    }

    public function rejectVoid(Payment $payment, User $reviewer, string $catatan): void
    {
        if ($payment->batal_status !== 'pending') {
            throw new TabitaException('Pengajuan pembatalan tidak ditemukan atau sudah diproses.');
        }
        if (! $reviewer->canApproveTransactions()) {
            throw new TabitaException('Akun developer tidak dapat meninjau pembatalan transaksi.');
        }
        if ((int) $payment->batal_diajukan_oleh === (int) $reviewer->id) {
            throw new TabitaException('Pengajuan pembatalan tidak boleh ditinjau oleh pengaju yang sama.');
        }

        $payment->update([
            'batal_status'        => 'rejected',
            'batal_ditinjau_oleh' => $reviewer->id,
            'batal_ditinjau_at'   => now(),
            'batal_catatan'       => $catatan,
        ]);

        AuditLogger::log('tabita.payment.void_rejected', $payment, "Menolak pembatalan {$payment->nomor}", [], ['catatan' => $catatan]);
    }

    private function snapshot(array $rows): array
    {
        return array_map(fn ($r) => ['ym' => $r['ym'], 'label' => $r['label'], 'nominal' => $r['nominal']], $rows);
    }

    private function createPeriods(Payment $payment, Membership $m, array $rows): void
    {
        foreach ($rows as $r) {
            [$t, $b] = Format::fromYm($r['ym']);
            PaymentPeriod::create([
                'tabita_payment_id'    => $payment->id,
                'tabita_membership_id' => $m->id,
                'tahun'                => $t,
                'bulan'                => $b,
                'nominal'              => $r['nominal'],
                'tabita_policy_id'     => $r['policy_id'],
            ]);
        }
    }
}
