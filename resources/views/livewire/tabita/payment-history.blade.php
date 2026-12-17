@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-4">
    @include('livewire.tabita.partials.flash')

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 grid grid-cols-2 md:grid-cols-6 gap-3 text-sm items-end">
        <div class="col-span-2">
            <label for="ph-s" class="block text-xs text-gray-500 mb-1">Cari</label>
            <input id="ph-s" wire:model.live.debounce.300ms="search" type="text" placeholder="No. kwitansi, no. anggota, nama" class="w-full rounded-lg border-gray-300 text-sm">
        </div>
        <div><label for="ph-d" class="block text-xs text-gray-500 mb-1">Dari</label><input id="ph-d" wire:model.live="dari" type="date" class="w-full rounded-lg border-gray-300 text-sm"></div>
        <div><label for="ph-sp" class="block text-xs text-gray-500 mb-1">Sampai</label><input id="ph-sp" wire:model.live="sampai" type="date" class="w-full rounded-lg border-gray-300 text-sm"></div>
        <div>
            <label for="ph-c" class="block text-xs text-gray-500 mb-1">Cara / metode</label>
            <select id="ph-c" wire:model.live="cara" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua cara</option><option value="personal">Personal</option><option value="kolektif">Kolektif</option><option value="migrasi">Migrasi data lama</option>
            </select>
            <select aria-label="Metode" wire:model.live="metode" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                <option value="">Semua metode</option><option value="tunai">Tunai</option><option value="transfer">Transfer</option>
            </select>
        </div>
        <div>
            <label for="ph-st" class="block text-xs text-gray-500 mb-1">Status</label>
            <select id="ph-st" wire:model.live="status" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="sah">Sah</option><option value="pending">Menunggu pembatalan</option><option value="batal">Dibatalkan</option><option value="">Semua</option>
            </select>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-100 text-sm text-gray-600">Total penerimaan sah sesuai filter: <span class="font-semibold text-gray-800">{{ $fmt::rupiah($total) }}</span></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-medium">Kwitansi</th>
                        <th class="px-4 py-2.5 text-left font-medium">Tgl. bayar</th>
                        <th class="px-4 py-2.5 text-left font-medium">Peserta</th>
                        <th class="px-4 py-2.5 text-left font-medium">Periode</th>
                        <th class="px-4 py-2.5 text-right font-medium">Total</th>
                        <th class="px-4 py-2.5 text-left font-medium">Cara</th>
                        <th class="px-4 py-2.5 text-left font-medium">Petugas</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($payments as $p)
                        <tr wire:key="ph-{{ $p->id }}" class="{{ $p->isSah() ? '' : 'bg-gray-50 text-gray-400 line-through' }}">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $p->nomor }}
                                @if ($p->collection) <p class="font-sans text-gray-400 no-underline">Setoran {{ $p->collection->nomor }}</p> @endif
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $p->tanggal_bayar->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5">{{ $p->membership?->family?->nama_kepala_keluarga }} <span class="text-xs text-gray-400">{{ $p->membership?->nomor_anggota }}</span></td>
                            <td class="px-4 py-2.5">{{ $p->periode_label }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $fmt::rupiah($p->total) }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $p->caraLabel() }} &bull; {{ $p->metodeLabel() }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $p->petugas?->name }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap no-underline">
                                @if ($p->batal_status === 'pending')
                                    <span class="rounded bg-orange-100 px-2 py-0.5 text-xs text-orange-700">Menunggu pembatalan</span>
                                @elseif ($p->batal_status === 'rejected')
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600" title="{{ $p->batal_catatan }}">Pembatalan ditolak</span>
                                @endif
                                @if ($p->cara !== 'migrasi')
                                    <a href="{{ route('tabita.kwitansi', $p) }}" target="_blank" class="ml-2 text-xs font-medium text-primary-600 hover:underline">Kwitansi</a>
                                @endif
                                @if ($p->isSah() && $p->batal_status !== 'pending')
                                    <button wire:click="openVoid({{ $p->id }})" class="ml-2 text-xs font-medium text-red-600 hover:underline">Ajukan batal</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-gray-400">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-100">{{ $payments->links() }}</div>
    </div>

    @include('livewire.tabita.partials.modal', ['show' => 'showVoid', 'title' => 'Ajukan pembatalan pembayaran', 'body' => 'livewire.tabita.partials.void-form'])
</div>
