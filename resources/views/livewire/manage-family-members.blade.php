<div class="space-y-5">
    @include('livewire.tabita.partials.flash')

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('keluarga') }}" wire:navigate class="text-xs text-primary-600 hover:underline">&larr; Data Keluarga</a>
                <h2 class="mt-1 text-lg font-semibold text-gray-800">{{ $family->nama_kepala_keluarga }}</h2>
                <p class="text-sm text-gray-500">{{ $family->kode_keluarga }} &bull; {{ $family->lingkungan?->nama ?? 'Tanpa lingkungan' }} &bull; {{ $family->no_hp ?: 'Tanpa no. HP' }}</p>
            </div>
            @if ($membership)
                <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700">
                    Peserta Tabita {{ $membership->nomor_anggota }} ({{ $membership->status }})
                </span>
            @endif
        </div>

        <form wire:submit="saveAlamat" class="mt-4 flex flex-col sm:flex-row gap-2">
            <label for="alamat" class="sr-only">Alamat</label>
            <input id="alamat" wire:model="alamat" type="text" placeholder="Alamat keluarga"
                class="flex-1 rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500">
            <button class="px-4 py-2 text-sm font-medium text-primary-700 border border-primary-200 rounded-lg hover:bg-primary-50">Simpan alamat</button>
        </form>
        @error('alamat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div>
                <h3 class="font-semibold text-gray-800">Anggota keluarga</h3>
                <p class="text-xs text-gray-500">Dipakai untuk kepesertaan Tabita per orang dan klaim santunan.</p>
            </div>
            <button wire:click="create" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">+ Tambah anggota</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-medium">Nama</th>
                        <th class="px-4 py-2.5 text-left font-medium">Hubungan</th>
                        <th class="px-4 py-2.5 text-left font-medium">L/P</th>
                        <th class="px-4 py-2.5 text-left font-medium">Tgl. lahir</th>
                        <th class="px-4 py-2.5 text-left font-medium">No. HP</th>
                        <th class="px-4 py-2.5 text-left font-medium">Keterangan</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($members as $m)
                        <tr wire:key="m-{{ $m->id }}" class="{{ $m->isDeceased() ? 'bg-gray-50 text-gray-500' : '' }}">
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $m->nama }}</td>
                            <td class="px-4 py-3">{{ $m->hubungan ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $m->jenis_kelamin ?: '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $m->tanggal_lahir?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $m->no_hp ?: '—' }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($m->isDeceased()) <span class="rounded bg-gray-200 px-2 py-0.5">Meninggal {{ $m->tanggal_meninggal->format('d/m/Y') }}</span> @endif
                                @if ($m->tabita_participations_count) <span class="rounded bg-primary-50 text-primary-700 px-2 py-0.5">Peserta Tabita</span> @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="edit({{ $m->id }})" class="text-xs font-medium text-primary-600 hover:underline">Ubah</button>
                                <button wire:click="delete({{ $m->id }})" wire:confirm="Hapus {{ $m->nama }}?" class="ml-3 text-xs font-medium text-red-600 hover:underline">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">Belum ada data anggota keluarga.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('livewire.tabita.partials.modal', ['show' => 'showForm', 'title' => $editingId ? 'Ubah anggota' : 'Tambah anggota', 'body' => 'livewire.partials.family-member-form'])
</div>
