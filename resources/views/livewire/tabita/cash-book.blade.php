@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-4">
    @include('livewire.tabita.partials.flash')

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex flex-wrap items-end gap-3 text-sm">
        <div><label for="cb-d" class="block text-xs text-gray-500 mb-1">Dari</label><input id="cb-d" wire:model.live="dari" type="date" class="rounded-lg border-gray-300 text-sm"></div>
        <div><label for="cb-s" class="block text-xs text-gray-500 mb-1">Sampai</label><input id="cb-s" wire:model.live="sampai" type="date" class="rounded-lg border-gray-300 text-sm"></div>
        <label class="flex items-center gap-2 pb-2"><input type="checkbox" wire:model.live="tampilkanBatal" class="rounded border-gray-300"> Tampilkan entri batal</label>
        <div class="flex-1"></div>
        <button wire:click="openForm" class="px-4 py-2 font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">+ Entri manual</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([['Saldo awal periode', $saldoAwal, ''], ['Masuk', $masuk, 'text-green-700'], ['Keluar', $keluar, 'text-red-700'], ['Saldo akhir', $saldoAkhir, 'font-bold']] as [$l, $v, $c])
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4"><p class="text-xs text-gray-500">{{ $l }}</p><p class="text-lg {{ $c }}">{{ $fmt::rupiah($v) }}</p></div>
        @endforeach
    </div>
    <p class="text-xs text-gray-500">Mutasi periode ini per metode:
        @foreach ($perMetode as $metode => $v) <span class="ml-2">{{ $metode ?: 'tanpa metode' }}: {{ $fmt::rupiah($v) }}</span> @endforeach
        — cocokkan mutasi "transfer" dengan rekening koran giro.</p>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="px-4 py-2.5 text-left font-medium">Tanggal</th>
                    <th class="px-4 py-2.5 text-left font-medium">Kategori</th>
                    <th class="px-4 py-2.5 text-left font-medium">Uraian</th>
                    <th class="px-4 py-2.5 text-right font-medium">Masuk</th>
                    <th class="px-4 py-2.5 text-right font-medium">Keluar</th>
                    <th class="px-4 py-2.5 text-right font-medium">Saldo</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($entries as $e)
                    <tr wire:key="ce-{{ $e->id }}" class="{{ $e->is_void ? 'text-gray-400 line-through' : '' }}">
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $e->tanggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ \App\Models\Tabita\CashEntry::KATEGORI[$e->kategori] ?? $e->kategori }}<p class="text-gray-400">{{ $e->metode }}</p></td>
                        <td class="px-4 py-2.5">{{ $e->uraian }}
                            <p class="text-xs text-gray-400 no-underline">{{ $e->petugas?->name }}{{ $e->is_void ? ' — dibatalkan: ' . $e->void_alasan : '' }}</p></td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap text-green-700">{{ $e->jenis === 'masuk' ? $fmt::rupiah($e->nominal) : '' }}</td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap text-red-700">{{ $e->jenis === 'keluar' ? $fmt::rupiah($e->nominal) : '' }}</td>
                        <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $fmt::rupiah($e->saldo_berjalan) }}</td>
                        <td class="px-4 py-2.5 text-right">
                            @if ($e->isManual() && ! $e->is_void)
                                <button wire:click="openVoid({{ $e->id }})" class="text-xs text-red-600 hover:underline">Batalkan</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-gray-400">Tidak ada mutasi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('livewire.tabita.partials.modal', ['show' => 'showForm', 'title' => 'Entri kas manual', 'body' => 'livewire.tabita.partials.cash-form'])
    @include('livewire.tabita.partials.modal', ['show' => 'showVoid', 'title' => 'Batalkan entri kas', 'body' => 'livewire.tabita.partials.cash-void-form'])
</div>
