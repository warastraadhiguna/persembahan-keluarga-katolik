<?php

namespace App\Services\Tabita;

use App\Models\FamilyMember;
use App\Models\Tabita\CashEntry;
use App\Models\Tabita\Claim;
use App\Models\Tabita\Membership;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan kelayakan & alur klaim santunan kematian.
 *
 * Hasil pemeriksaan TIDAK otomatis menjadi keputusan: klaim tetap harus disetujui peninjau
 * (orang yang berbeda dengan pengaju). Bila aturan belum ditetapkan di kebijakan, butir
 * pemeriksaan bernilai "cek" dan klaim ditandai "perlu verifikasi".
 */
class ClaimService
{
    public function __construct(private ?DuesCalculator $calc = null)
    {
    }

    private function calc(): DuesCalculator
    {
        return $this->calc ??= new DuesCalculator();
    }

    /**
     * @return array{kelayakan:string, checks: array<int, array{key:string, label:string, hasil:string, detail:string}>, policy: ?\App\Models\Tabita\Policy, nominal_hak: ?float, komponen: ?array}
     */
    public function evaluate(Membership $m, FamilyMember $member, CarbonInterface $tanggalMeninggal, ?int $ignoreClaimId = null): array
    {
        $calc   = $this->calc();
        $date   = Carbon::instance($tanggalMeninggal)->startOfDay();
        $policy = $calc->policyForDate($date);
        $m->loadMissing(['periods', 'participants']);
        $checks = [];

        $add = function (string $key, string $label, string $hasil, string $detail) use (&$checks) {
            $checks[] = compact('key', 'label', 'hasil', 'detail');
        };

        // 1. Kepesertaan aktif pada tanggal meninggal
        if ($m->tanggal_mulai->gt($date)) {
            $add('kepesertaan', 'Status kepesertaan', 'gagal', 'Tanggal meninggal sebelum tanggal mulai kepesertaan (' . $m->tanggal_mulai->format('d/m/Y') . ').');
        } elseif ($m->status === 'nonaktif' && ($m->tanggal_nonaktif === null || $m->tanggal_nonaktif->lt($date))) {
            $add('kepesertaan', 'Status kepesertaan', 'gagal', 'Kepesertaan nonaktif' . ($m->tanggal_nonaktif ? ' sejak ' . $m->tanggal_nonaktif->format('d/m/Y') : '') . '.');
        } else {
            $add('kepesertaan', 'Status kepesertaan', 'ok', 'Aktif sejak ' . $m->tanggal_mulai->format('d/m/Y') . '.');
        }

        // 2. Almarhum/ah tercakup kepesertaan
        $participant = $m->participants->firstWhere('family_member_id', $member->id);
        $mulaiTercakup = $m->tanggal_mulai;

        if ((int) $member->family_id !== (int) $m->family_id) {
            $add('tercakup', 'Tercakup kepesertaan', 'gagal', 'Bukan anggota KK peserta.');
        } elseif ($policy?->isPerIndividu()) {
            if (! $participant) {
                $add('tercakup', 'Tercakup kepesertaan', 'gagal', 'Tidak terdaftar sebagai peserta individu.');
            } elseif (! $participant->activeOn($date)) {
                $add('tercakup', 'Tercakup kepesertaan', 'gagal', 'Kepesertaan individu tidak aktif pada tanggal meninggal.');
            } else {
                $mulaiTercakup = $participant->tanggal_mulai;
                $add('tercakup', 'Tercakup kepesertaan', 'ok', 'Peserta individu sejak ' . $participant->tanggal_mulai->format('d/m/Y') . '.');
            }
        } else {
            $add('tercakup', 'Tercakup kepesertaan', 'ok', 'Anggota KK peserta (basis per KK).');
        }

        // 3. Kebijakan berlaku
        if (! $policy) {
            $add('kebijakan', 'Kebijakan berlaku', 'cek', 'Tidak ada kebijakan berlaku pada tanggal meninggal.');
        } else {
            $add('kebijakan', 'Kebijakan berlaku', 'ok', $policy->nama . ' (sejak ' . $policy->berlaku_mulai->format('d/m/Y') . ').');
        }

        // 4. Masa tunggu
        $masa = (int) $mulaiTercakup->diffInMonths($date);
        if ($policy?->masa_tunggu_bulan === null) {
            $add('masa_tunggu', 'Masa tunggu', 'cek', "Masa tunggu belum ditetapkan. Masa kepesertaan: {$masa} bulan.");
        } elseif ($masa >= $policy->masa_tunggu_bulan) {
            $add('masa_tunggu', 'Masa tunggu', 'ok', "{$masa} bulan (minimal {$policy->masa_tunggu_bulan} bulan).");
        } else {
            $add('masa_tunggu', 'Masa tunggu', 'gagal', "Baru {$masa} bulan, minimal {$policy->masa_tunggu_bulan} bulan.");
        }

        // 5. Iuran s.d. bulan meninggal
        $deathYm = Format::ym($date->year, $date->month);
        $arrears = $calc->arrears($m, $deathYm);
        $tunggak = $arrears['bulan'];
        $detailTunggak = $tunggak === 0
            ? 'Iuran lunas s.d. ' . Format::ymLabel($deathYm, false) . '.'
            : "Tunggakan {$tunggak} bulan (" . Format::rupiah($arrears['nominal']) . ') s.d. ' . Format::ymLabel($deathYm, false) . '.';

        if ($tunggak === 0) {
            $add('iuran', 'Iuran', 'ok', $detailTunggak);
        } elseif ($policy?->maks_tunggakan_bulan === null) {
            $add('iuran', 'Iuran', 'cek', $detailTunggak . ' Batas tunggakan belum ditetapkan.');
        } elseif ($tunggak <= $policy->maks_tunggakan_bulan) {
            $add('iuran', 'Iuran', 'ok', $detailTunggak . " Masih dalam batas {$policy->maks_tunggakan_bulan} bulan.");
        } else {
            $add('iuran', 'Iuran', 'gagal', $detailTunggak . " Melebihi batas {$policy->maks_tunggakan_bulan} bulan.");
        }

        // 6. Klaim ganda
        $existing = Claim::where('family_member_id', $member->id)
            ->where('status', '!=', 'ditolak')
            ->when($ignoreClaimId, fn ($q) => $q->where('id', '!=', $ignoreClaimId))
            ->first();
        if ($existing) {
            $add('ganda', 'Klaim ganda', 'gagal', "Sudah ada klaim {$existing->nomor} untuk orang yang sama.");
        } else {
            $add('ganda', 'Klaim ganda', 'ok', 'Belum pernah diklaim.');
        }

        // 7. Besaran santunan
        $komponen = $policy?->santunan_komponen ?: null;
        $nominal  = $policy?->santunanTotal();
        if ($nominal === null) {
            $add('nominal', 'Besaran santunan', 'cek', 'Komponen santunan belum ditetapkan pada kebijakan.');
        } else {
            $add('nominal', 'Besaran santunan', 'ok', Format::rupiah($nominal) . ' sesuai kebijakan.');
        }

        $hasil = array_column($checks, 'hasil');
        $kelayakan = in_array('gagal', $hasil, true) ? 'tidak_layak' : (in_array('cek', $hasil, true) ? 'perlu_verifikasi' : 'layak');

        return [
            'kelayakan'   => $kelayakan,
            'checks'      => $checks,
            'policy'      => $policy,
            'nominal_hak' => $nominal,
            'komponen'    => $komponen,
        ];
    }

    public function submit(Membership $m, FamilyMember $member, CarbonInterface $tanggalMeninggal, User $user, array $data = []): Claim
    {
        if ($tanggalMeninggal->isFuture()) {
            throw new TabitaException('Tanggal meninggal tidak boleh di masa depan.');
        }

        return DB::transaction(function () use ($m, $member, $tanggalMeninggal, $user, $data) {
            // Kunci data almarhum/ah agar tidak ada dua klaim bersamaan.
            $member = FamilyMember::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $m      = Membership::with(['periods', 'participants', 'family'])->findOrFail($m->id);

            $eval = $this->evaluate($m, $member, $tanggalMeninggal);

            $dup = collect($eval['checks'])->firstWhere('key', 'ganda');
            if ($dup['hasil'] === 'gagal') {
                throw new TabitaException($dup['detail']);
            }

            $claim = Claim::create([
                'nomor'                => DocumentNumber::next('KLM', 'tabita_claims', null, 4),
                'tabita_membership_id' => $m->id,
                'family_member_id'     => $member->id,
                'tanggal_meninggal'    => Carbon::instance($tanggalMeninggal)->toDateString(),
                'nama_pelapor'         => $data['nama_pelapor'] ?? null,
                'hp_pelapor'           => $data['hp_pelapor'] ?? null,
                'tabita_policy_id'     => $eval['policy']?->id,
                'kelayakan'            => $eval['kelayakan'],
                'hasil_pemeriksaan'    => $eval['checks'],
                'nominal_hak'          => $eval['nominal_hak'],
                'komponen'             => $eval['komponen'],
                'status'               => 'diajukan',
                'catatan'              => $data['catatan'] ?? null,
                'diajukan_oleh'        => $user->id,
            ]);

            AuditLogger::log('tabita.claim.submitted', $claim,
                "Mengajukan klaim {$claim->nomor} untuk {$member->nama} ({$m->family?->nama_kepala_keluarga})",
                [], ['kelayakan' => $eval['kelayakan'], 'nominal_hak' => $eval['nominal_hak']]);

            return $claim;
        });
    }

    public function approve(Claim $claim, User $reviewer, float $nominal, ?string $catatan): void
    {
        DB::transaction(function () use ($claim, $reviewer, $nominal, $catatan) {
            $c = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($c->status !== 'diajukan') {
                throw new TabitaException('Klaim ini sudah diproses.');
            }
            if (! $reviewer->canApproveTransactions()) {
                throw new TabitaException('Akun developer tidak dapat menyetujui klaim.');
            }
            if ((int) $c->diajukan_oleh === (int) $reviewer->id) {
                throw new TabitaException('Klaim tidak boleh disetujui oleh pengaju yang sama.');
            }
            if ($nominal <= 0) {
                throw new TabitaException('Nominal yang disetujui harus lebih dari 0.');
            }
            if ($c->nominal_hak !== null && $nominal > (float) $c->nominal_hak) {
                throw new TabitaException('Nominal yang disetujui melebihi hak santunan sesuai kebijakan (' . Format::rupiah($c->nominal_hak) . ').');
            }
            if ($c->kelayakan !== 'layak' && blank($catatan)) {
                throw new TabitaException('Klaim berstatus "' . Claim::kelayakanLabel($c->kelayakan) . '": catatan verifikasi wajib diisi.');
            }

            $c->update([
                'status'            => 'disetujui',
                'nominal_disetujui' => $nominal,
                'ditinjau_oleh'     => $reviewer->id,
                'ditinjau_at'       => now(),
                'catatan_peninjau'  => $catatan,
            ]);

            $member = $c->member;
            if ($member && $member->tanggal_meninggal === null) {
                $member->update(['tanggal_meninggal' => $c->tanggal_meninggal]);
            }

            // Kepesertaan individu almarhum/ah berakhir pada tanggal meninggal.
            \App\Models\Tabita\Participant::where('tabita_membership_id', $c->tabita_membership_id)
                ->where('family_member_id', $c->family_member_id)
                ->whereNull('tanggal_selesai')
                ->update(['tanggal_selesai' => $c->tanggal_meninggal]);

            AuditLogger::log('tabita.claim.approved', $c, "Menyetujui klaim {$c->nomor}" . ($c->kelayakan !== 'layak' ? ' (dengan verifikasi manual)' : ''),
                ['status' => 'diajukan'], ['status' => 'disetujui', 'nominal' => $nominal, 'kelayakan' => $c->kelayakan, 'catatan' => $catatan]);
        });
    }

    public function reject(Claim $claim, User $reviewer, string $catatan): void
    {
        if ($claim->status !== 'diajukan') {
            throw new TabitaException('Klaim ini sudah diproses.');
        }
        if (! $reviewer->canApproveTransactions()) {
            throw new TabitaException('Akun developer tidak dapat meninjau klaim.');
        }
        if ((int) $claim->diajukan_oleh === (int) $reviewer->id) {
            throw new TabitaException('Klaim tidak boleh ditinjau oleh pengaju yang sama.');
        }

        $claim->update([
            'status'           => 'ditolak',
            'ditinjau_oleh'    => $reviewer->id,
            'ditinjau_at'      => now(),
            'catatan_peninjau' => $catatan,
        ]);

        AuditLogger::log('tabita.claim.rejected', $claim, "Menolak klaim {$claim->nomor}", [], ['catatan' => $catatan]);
    }

    /** @param array{tanggal_cair:string, metode_cair:string, nama_penerima:string, bukti_cair?:?string} $data */
    public function disburse(Claim $claim, User $user, array $data): void
    {
        DB::transaction(function () use ($claim, $user, $data) {
            $c = Claim::with(['member', 'membership.family'])->whereKey($claim->id)->lockForUpdate()->firstOrFail();

            if ($c->status !== 'disetujui') {
                throw new TabitaException('Hanya klaim yang sudah disetujui yang dapat dicairkan.');
            }

            $c->update([
                'status'        => 'dicairkan',
                'dicairkan_oleh'=> $user->id,
                'dicairkan_at'  => now(),
                'tanggal_cair'  => $data['tanggal_cair'],
                'metode_cair'   => $data['metode_cair'],
                'nama_penerima' => $data['nama_penerima'],
                'bukti_cair'    => $data['bukti_cair'] ?? null,
            ]);

            CashEntry::create([
                'tanggal'     => $data['tanggal_cair'],
                'jenis'       => 'keluar',
                'kategori'    => 'santunan',
                'uraian'      => "Santunan {$c->nomor} alm. {$c->member?->nama} ({$c->membership?->family?->nama_kepala_keluarga}), penerima {$data['nama_penerima']}",
                'nominal'     => $c->nominal_disetujui,
                'metode'      => $data['metode_cair'],
                'source_type' => 'claim',
                'source_id'   => $c->id,
                'user_id'     => $user->id,
            ]);

            AuditLogger::log('tabita.claim.disbursed', $c, "Mencairkan klaim {$c->nomor} sebesar " . Format::rupiah($c->nominal_disetujui),
                ['status' => 'disetujui'], ['status' => 'dicairkan', 'penerima' => $data['nama_penerima'], 'metode' => $data['metode_cair']]);
        });
    }
}
