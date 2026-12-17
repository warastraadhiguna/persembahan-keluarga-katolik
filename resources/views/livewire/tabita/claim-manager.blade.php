@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-4">
    @include('livewire.tabita.partials.flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-sm">
            <label for="cm-f" class="text-gray-600">Status</label>
            <select id="cm-f" wire:model.live="filterStatus" class="rounded-lg border-gray-300 text-sm">
                <option value="">Semua</option><option value="diajukan">Diajukan</option><option value="disetujui">Disetujui (belum cair)</option>
                <option value="dicairkan">Dicairkan</option><option value="ditolak">Ditolak</option>
            </select>
        </div>
        <button wire:click="openCreate" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">+ Ajukan klaim kematian</button>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="px-4 py-2.5 text-left font-medium">No. klaim</th>
                    <th class="px-4 py-2.5 text-left font-medium">Almarhum/ah</th>
                    <th class="px-4 py-2.5 text-left font-medium">Tgl. meninggal</th>
                    <th class="px-4 py-2.5 text-left font-medium">Kelayakan</th>
                    <th class="px-4 py-2.5 text-right font-medium">Nominal</th>
                    <th class="px-4 py-2.5 text-left font-medium">Status</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($claims as $c)
                    <tr wire:key="cl-{{ $c->id }}">
                        <td class="px-4 py-3 font-mono text-xs">{{ $c->nomor }}</td>
                        <td class="px-4 py-3"><p class="font-medium text-gray-800">{{ $c->member?->nama }}</p>
                            <p class="text-xs text-gray-400">{{ $c->membership?->family?->nama_kepala_keluarga }} &bull; {{ $c->membership?->nomor_anggota }}</p></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $c->tanggal_meninggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">@include('livewire.tabita.partials.kelayakan-badge', ['kelayakan' => $c->kelayakan])</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $fmt::rupiah($c->nominal_disetujui ?? $c->nominal_hak) }}</td>
                        <td class="px-4 py-3">{{ \App\Models\Tabita\Claim::statusLabel($c->status) }}</td>
                        <td class="px-4 py-3 text-right"><button wire:click="openDetail({{ $c->id }})" class="text-xs font-medium text-primary-600 hover:underline">Detail</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-gray-400">Belum ada klaim.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-gray-100">{{ $claims->links() }}</div>
    </div>

    @include('livewire.tabita.partials.modal', ['show' => 'showCreate', 'title' => 'Ajukan klaim santunan kematian', 'body' => 'livewire.tabita.partials.claim-create-form', 'wide' => true])
    @include('livewire.tabita.partials.modal', ['show' => 'showDetail', 'title' => 'Detail klaim', 'body' => 'livewire.tabita.partials.claim-detail', 'wide' => true])
</div>
