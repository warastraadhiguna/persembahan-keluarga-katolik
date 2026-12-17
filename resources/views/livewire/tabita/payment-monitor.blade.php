@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-4">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 grid grid-cols-2 md:grid-cols-6 gap-3 text-sm items-end">
        <div>
            <label for="pm-t" class="block text-xs text-gray-500 mb-1">Tahun</label>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="$set('tahun', {{ $tahun - 1 }})" class="px-2 py-2 border border-gray-200 rounded-lg" aria-label="Tahun sebelumnya">&lsaquo;</button>
                <input id="pm-t" wire:model.live.debounce.500ms="tahun" type="number" class="w-20 rounded-lg border-gray-300 text-sm text-center">
                <button type="button" wire:click="$set('tahun', {{ $tahun + 1 }})" class="px-2 py-2 border border-gray-200 rounded-lg" aria-label="Tahun berikutnya">&rsaquo;</button>
            </div>
        </div>
        <div class="col-span-2 md:col-span-1">
            <label for="pm-s" class="block text-xs text-gray-500 mb-1">Cari</label>
            <input id="pm-s" wire:model.live.debounce.300ms="search" type="text" placeholder="Nama / no. anggota / HP" class="w-full rounded-lg border-gray-300 text-sm">
        </div>
        <div>
            <label for="pm-w" class="block text-xs text-gray-500 mb-1">Wilayah</label>
            <select id="pm-w" wire:model.live="filterWilayah" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua</option>
                @foreach ($this->wilayahs as $w) <option value="{{ $w->id }}">{{ $w->nama }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="pm-l" class="block text-xs text-gray-500 mb-1">Lingkungan</label>
            <select id="pm-l" wire:model.live="filterLingkungan" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua</option>
                @foreach ($this->lingkungans as $l) <option value="{{ $l->id }}">{{ $l->nama }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="pm-p" class="block text-xs text-gray-500 mb-1">Pembayaran</label>
            <select id="pm-p" wire:model.live="filterPembayaran" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua</option><option value="menunggak">Menunggak</option><option value="lancar">Tidak menunggak</option><option value="dimuka">Ada bayar di muka</option>
            </select>
        </div>
        <div>
            <label for="pm-st" class="block text-xs text-gray-500 mb-1">Kepesertaan</label>
            <select id="pm-st" wire:model.live="filterStatus" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option><option value="">Semua</option>
            </select>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        @include('livewire.tabita.partials.legend')
        <p class="text-sm text-gray-600">{{ $total }} peserta &bull; <span class="text-red-600 font-medium">{{ $jumlahTunggak }} menunggak</span></p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-3 py-2.5 text-left font-medium sticky left-0 bg-gray-50">Peserta</th>
                        @foreach ($fmt::BULAN_PENDEK as $b) <th class="px-1 py-2.5 text-center font-medium text-xs">{{ $b }}</th> @endforeach
                        <th class="px-3 py-2.5 text-left font-medium">Lunas s.d.</th>
                        <th class="px-3 py-2.5 text-left font-medium">Tunggakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($rows as $r)
                        @php($m = $r['m'])
                        <tr wire:key="pm-{{ $m->id }}">
                            <td class="px-3 py-2 sticky left-0 bg-white min-w-48">
                                <p class="font-medium text-gray-800">{{ $m->family?->nama_kepala_keluarga }}</p>
                                <p class="text-xs text-gray-400">{{ $m->nomor_anggota }} &bull; {{ $m->family?->lingkungan?->nama ?? '-' }} &bull; mulai {{ $m->tanggal_mulai->format('m/Y') }}
                                    @if ($m->kategori === 'klmtd') &bull; <span class="text-amber-700">KLMTD</span> @endif</p>
                            </td>
                            @foreach ($r['statuses'] as $st)
                                <td class="px-1 py-2 text-center">@include('livewire.tabita.partials.status-cell', ['status' => $st])</td>
                            @endforeach
                            <td class="px-3 py-2 whitespace-nowrap">{{ $r['summary']['lunas_sampai_label'] }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                @if ($r['summary']['tunggakan_bulan'])
                                    <span class="text-red-600 font-medium">{{ $r['summary']['tunggakan_bulan'] }} bln</span>
                                    <span class="text-xs text-gray-500">{{ $fmt::rupiah($r['summary']['tunggakan_nominal']) }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                                @if (auth()->user()->canAccessMenu('tabita-iuran'))
                                    <a href="{{ route('tabita.pembayaran', ['m' => $m->id]) }}" class="ml-2 text-xs text-primary-600 hover:underline">Bayar</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="15" class="px-4 py-12 text-center text-gray-400">Tidak ada peserta.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-100">{{ $rows->links() }}</div>
    </div>
</div>
