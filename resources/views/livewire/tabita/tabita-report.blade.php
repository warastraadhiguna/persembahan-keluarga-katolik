@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([
            ['Saldo kas Tabita', $fmt::rupiah($ringkasan['saldo']), $ringkasan['saldo'] < 0 ? 'text-red-700' : 'text-gray-800'],
            ['Peserta aktif (KK)', number_format($ringkasan['peserta_aktif'], 0, ',', '.') . ' KK', 'text-gray-800'],
            ['Penerimaan iuran bulan ini', $fmt::rupiah($ringkasan['penerimaan_bulan_ini']), 'text-green-700'],
            ['Santunan dicairkan tahun ini', $fmt::rupiah($ringkasan['santunan_tahun_ini']), 'text-red-700'],
        ] as [$l, $v, $c])
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4"><p class="text-xs text-gray-500">{{ $l }}</p><p class="mt-1 text-xl font-semibold {{ $c }}">{{ $v }}</p></div>
        @endforeach
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        <div class="bg-white rounded-xl border border-gray-100 p-3">Peserta individu aktif: <b>{{ $ringkasan['peserta_individu'] }}</b> &bull; KLMTD: <b>{{ $ringkasan['peserta_klmtd'] }}</b></div>
        <div class="bg-white rounded-xl border border-gray-100 p-3">Menunggak: <b class="text-red-600">{{ $ringkasan['menunggak_peserta'] }}</b> peserta ({{ $fmt::rupiah($ringkasan['menunggak_nominal']) }})</div>
        <div class="bg-white rounded-xl border border-gray-100 p-3" title="Iuran yang sudah diterima untuk bulan-bulan mendatang">Iuran dibayar di muka: <b>{{ $fmt::rupiah($ringkasan['iuran_di_muka']) }}</b></div>
        <div class="bg-white rounded-xl border border-gray-100 p-3">Menunggu proses: <b>{{ $ringkasan['klaim_menunggu'] }}</b> klaim, <b>{{ $ringkasan['batal_menunggu'] }}</b> pembatalan</div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <h3 class="font-semibold text-gray-800">Indikator keberlangsungan dana</h3>
        <p class="text-xs text-gray-500 mb-3">Rata-rata per bulan, {{ $keberlangsungan['periode'] }}. Gambaran kasar untuk diskusi pengurus, bukan proyeksi aktuaria.</p>
        <dl class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
            <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Iuran masuk / bulan</dt><dd class="font-semibold">{{ $fmt::rupiah($keberlangsungan['rata_iuran']) }}</dd></div>
            <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Santunan keluar / bulan</dt><dd class="font-semibold">{{ $fmt::rupiah($keberlangsungan['rata_santunan']) }} <span class="text-xs font-normal text-gray-500">({{ number_format($keberlangsungan['rata_klaim'], 1, ',', '.') }} klaim)</span></dd></div>
            <div class="rounded-lg {{ $keberlangsungan['selisih'] < 0 ? 'bg-red-50' : 'bg-green-50' }} p-3"><dt class="text-xs text-gray-500">Selisih / bulan</dt>
                <dd class="font-semibold {{ $keberlangsungan['selisih'] < 0 ? 'text-red-700' : 'text-green-700' }}">{{ $fmt::rupiah($keberlangsungan['selisih']) }}</dd></div>
            <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Saldo cukup untuk</dt>
                <dd class="font-semibold">{{ $keberlangsungan['bulan_bertahan'] === null ? 'Tidak defisit' : $keberlangsungan['bulan_bertahan'] . ' bulan lagi' }}</dd></div>
        </dl>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 px-5 py-4 border-b border-gray-100">
            <div>
                <h3 class="font-semibold text-gray-800">Rekap bulanan per wilayah / lingkungan</h3>
                <p class="text-xs text-gray-500">"Sudah/belum bayar" menurut periode iuran bulan tersebut; "penerimaan kas" menurut tanggal uang diterima.</p>
            </div>
            <div class="flex items-end gap-2 text-sm">
                <div><label for="tr-b" class="block text-xs text-gray-500 mb-1">Bulan</label>
                    <select id="tr-b" wire:model.live="bulan" class="rounded-lg border-gray-300 text-sm">
                        @foreach ($fmt::BULAN as $i => $n) <option value="{{ $i }}">{{ $n }}</option> @endforeach
                    </select></div>
                <div><label for="tr-t" class="block text-xs text-gray-500 mb-1">Tahun</label>
                    <input id="tr-t" wire:model.live.debounce.500ms="tahun" type="number" class="w-24 rounded-lg border-gray-300 text-sm"></div>
                <a href="{{ route('tabita.laporan.excel', ['tahun' => $tahun, 'bulan' => $bulan]) }}" class="px-4 py-2 font-medium text-green-700 border border-green-200 rounded-lg hover:bg-green-50">Unduh Excel</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-medium">Wilayah</th>
                        <th class="px-4 py-2.5 text-left font-medium">Lingkungan</th>
                        <th class="px-4 py-2.5 text-right font-medium">Peserta</th>
                        <th class="px-4 py-2.5 text-right font-medium">Sudah bayar</th>
                        <th class="px-4 py-2.5 text-right font-medium">Belum bayar</th>
                        <th class="px-4 py-2.5 text-right font-medium">Iuran periode ini</th>
                        <th class="px-4 py-2.5 text-right font-medium">Penerimaan kas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($rekap as $r)
                        <tr>
                            <td class="px-4 py-2.5">{{ $r['wilayah'] }}</td>
                            <td class="px-4 py-2.5">{{ $r['lingkungan'] }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $r['peserta'] }}</td>
                            <td class="px-4 py-2.5 text-right text-green-700">{{ $r['sudah_bayar'] }}</td>
                            <td class="px-4 py-2.5 text-right {{ $r['belum_bayar'] ? 'text-red-600' : '' }}">{{ $r['belum_bayar'] }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $fmt::rupiah($r['iuran_periode']) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $fmt::rupiah($r['penerimaan_kas']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">Belum ada peserta.</td></tr>
                    @endforelse
                </tbody>
                @if (count($rekap))
                    @php($c = collect($rekap))
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="2" class="px-4 py-2.5">Total</td>
                            <td class="px-4 py-2.5 text-right">{{ $c->sum('peserta') }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $c->sum('sudah_bayar') }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $c->sum('belum_bayar') }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $fmt::rupiah($c->sum('iuran_periode')) }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $fmt::rupiah($c->sum('penerimaan_kas')) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800">Tunggakan terbesar</h3>
            <p class="text-xs text-gray-500">Daftar lengkap ada di file Excel dan di halaman Monitoring.</p>
        </div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-50">
                @forelse ($tunggakan as $t)
                    <tr>
                        <td class="px-4 py-2.5"><span class="font-medium">{{ $t['membership']->family?->nama_kepala_keluarga }}</span> <span class="text-xs text-gray-400">{{ $t['membership']->nomor_anggota }} &bull; {{ $t['membership']->family?->lingkungan?->nama }}</span></td>
                        <td class="px-4 py-2.5 text-gray-500">Lunas s.d. {{ $t['lunas_sampai'] }}</td>
                        <td class="px-4 py-2.5 text-right text-red-600 font-medium">{{ $t['bulan'] }} bln</td>
                        <td class="px-4 py-2.5 text-right">{{ $fmt::rupiah($t['nominal']) }}</td>
                    </tr>
                @empty
                    <tr><td class="px-4 py-8 text-center text-gray-400">Tidak ada tunggakan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
