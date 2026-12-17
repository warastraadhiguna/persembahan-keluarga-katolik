<div class="space-y-4">
    @include('livewire.tabita.partials.flash')

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
        <div class="flex flex-col lg:flex-row lg:items-end gap-3">
            <div class="flex-1">
                <label for="ms-search" class="block text-xs text-gray-500 mb-1">Cari</label>
                <input id="ms-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Nama KK / anggota, no. anggota, kode keluarga, no. HP"
                    class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1" for="ms-w">Wilayah</label>
                <select id="ms-w" wire:model.live="filterWilayah" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua</option>
                    @foreach ($this->wilayahs as $w) <option value="{{ $w->id }}">{{ $w->nama }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1" for="ms-l">Lingkungan</label>
                <select id="ms-l" wire:model.live="filterLingkungan" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua</option>
                    @foreach ($this->lingkungans as $l) <option value="{{ $l->id }}">{{ $l->nama }}</option> @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1" for="ms-s">Status</label>
                <select id="ms-s" wire:model.live="filterStatus" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua</option><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1" for="ms-k">Kategori</label>
                <select id="ms-k" wire:model.live="filterKategori" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua</option><option value="reguler">Reguler</option><option value="klmtd">KLMTD</option>
                </select>
            </div>
            <button wire:click="create" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg whitespace-nowrap">+ Daftarkan peserta</button>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-medium">No. anggota</th>
                        <th class="px-4 py-2.5 text-left font-medium">Keluarga</th>
                        <th class="px-4 py-2.5 text-left font-medium">Mulai</th>
                        <th class="px-4 py-2.5 text-left font-medium">Kategori</th>
                        <th class="px-4 py-2.5 text-left font-medium">Peserta individu</th>
                        <th class="px-4 py-2.5 text-left font-medium">Lunas s.d.</th>
                        <th class="px-4 py-2.5 text-left font-medium">Tunggakan</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($memberships as $m)
                        @php($s = $calc->summary($m))
                        <tr wire:key="ms-{{ $m->id }}">
                            <td class="px-4 py-3 font-mono text-xs">{{ $m->nomor_anggota }}
                                @if ($m->status === 'nonaktif') <span class="ml-1 rounded bg-gray-200 px-1.5 py-0.5 font-sans text-gray-600">Nonaktif</span> @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $m->family?->nama_kepala_keluarga }}</p>
                                <p class="text-xs text-gray-400">{{ $m->family?->lingkungan?->wilayah?->nama }} &bull; {{ $m->family?->lingkungan?->nama ?? 'Tanpa lingkungan' }}</p>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $m->tanggal_mulai->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded px-2 py-0.5 text-xs {{ $m->kategori === 'klmtd' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700' }}">{{ $m->kategoriLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @php($aktifInd = $m->participants->whereNull('tanggal_selesai')->count())
                                {{ $aktifInd }} orang
                                @if ($individuAktif && $aktifInd === 0)
                                    <p class="text-xs text-red-600">Belum ada peserta — iuran tidak dapat dihitung</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $s['lunas_sampai_label'] }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($s['tunggakan_bulan'] > 0)
                                    <span class="font-medium text-red-600">{{ $s['tunggakan_bulan'] }} bln</span>
                                    <span class="text-xs text-gray-500">({{ \App\Services\Tabita\Format::rupiah($s['tunggakan_nominal']) }})</span>
                                @else
                                    <span class="text-green-700">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if (auth()->user()->canAccessMenu('tabita-iuran'))
                                    <a href="{{ route('tabita.pembayaran', ['m' => $m->id]) }}" class="text-xs font-medium text-primary-600 hover:underline">Bayar</a>
                                @endif
                                <a href="{{ route('keluarga.anggota', $m->family_id) }}" wire:navigate class="ml-3 text-xs font-medium text-gray-600 hover:underline">Anggota</a>
                                <button wire:click="edit({{ $m->id }})" class="ml-3 text-xs font-medium text-primary-600 hover:underline">Ubah</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-gray-400">Belum ada peserta yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-100">{{ $memberships->links() }}</div>
    </div>

    @include('livewire.tabita.partials.modal', ['show' => 'showForm', 'title' => $editingId ? 'Ubah peserta Tabita' : 'Daftarkan peserta Tabita', 'body' => 'livewire.tabita.partials.membership-form', 'wide' => true])
</div>
