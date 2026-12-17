<form wire:submit="submit" class="space-y-4 text-sm">
    @if (! $this->membership)
        <div>
            <label for="cc-s" class="block text-gray-600 mb-1">Cari peserta (nama almarhum/ah, kepala keluarga, no. anggota, no. HP)</label>
            <input id="cc-s" wire:model.live.debounce.300ms="search" type="text" class="w-full rounded-lg border-gray-300 text-sm">
            @error('membershipId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @if ($search)
                <div class="mt-1 rounded-lg border border-gray-100 divide-y divide-gray-50 max-h-60 overflow-y-auto">
                    @forelse ($this->results as $r)
                        <button type="button" wire:click="selectMembership({{ $r->id }})" class="w-full text-left px-3 py-2 hover:bg-gray-50">
                            <span class="font-medium">{{ $r->family?->nama_kepala_keluarga }}</span>
                            <span class="text-xs text-gray-500">{{ $r->nomor_anggota }} &bull; {{ $r->family?->lingkungan?->nama ?? '-' }} {{ $r->status === 'nonaktif' ? '(nonaktif)' : '' }}</span>
                        </button>
                    @empty
                        <p class="px-3 py-2 text-gray-400">Tidak ditemukan. Pastikan keluarga terdaftar sebagai peserta Tabita.</p>
                    @endforelse
                </div>
            @endif
        </div>
    @else
        @php($m = $this->membership)
        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-4 py-3">
            <div>
                <p class="font-medium text-gray-800">{{ $m->family?->nama_kepala_keluarga }} <span class="font-mono text-xs text-gray-500">{{ $m->nomor_anggota }}</span></p>
                <p class="text-xs text-gray-500">{{ $m->family?->lingkungan?->nama ?? '-' }} &bull; mulai {{ $m->tanggal_mulai->format('d/m/Y') }} &bull; {{ $m->kategoriLabel() }}</p>
            </div>
            <button type="button" wire:click="$set('membershipId', null)" class="text-xs text-primary-600 hover:underline">Ganti</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="cc-m" class="block text-gray-600 mb-1">Almarhum/ah <span class="text-red-500">*</span></label>
                <select id="cc-m" wire:model.live="memberId" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">— Pilih anggota keluarga —</option>
                    @foreach ($m->family->members as $fm) <option value="{{ $fm->id }}">{{ $fm->nama }} {{ $fm->hubungan ? "({$fm->hubungan})" : '' }}</option> @endforeach
                </select>
                @error('memberId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <div class="mt-2 flex gap-2">
                    <label for="cc-new" class="sr-only">Nama anggota baru</label>
                    <input id="cc-new" wire:model="newMemberName" type="text" placeholder="Belum terdata? Tambah nama" class="flex-1 rounded-lg border-gray-300 text-xs">
                    <button type="button" wire:click="addMember" class="px-3 text-xs border border-gray-200 rounded-lg">Tambah</button>
                </div>
                @error('newMemberName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="cc-t" class="block text-gray-600 mb-1">Tanggal meninggal <span class="text-red-500">*</span></label>
                <input id="cc-t" wire:model.live="tanggal_meninggal" type="date" class="w-full rounded-lg border-gray-300 text-sm">
                @error('tanggal_meninggal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="cc-p" class="block text-gray-600 mb-1">Nama pelapor / ahli waris</label>
                <input id="cc-p" wire:model="nama_pelapor" type="text" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label for="cc-h" class="block text-gray-600 mb-1">No. HP pelapor</label>
                <input id="cc-h" wire:model="hp_pelapor" type="text" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
        </div>

        @if ($ev = $this->evaluation)
            <div class="rounded-lg border border-gray-100 p-3">
                <div class="flex items-center justify-between">
                    <p class="font-medium text-gray-700">Hasil pemeriksaan otomatis</p>
                    @include('livewire.tabita.partials.kelayakan-badge', ['kelayakan' => $ev['kelayakan']])
                </div>
                @include('livewire.tabita.partials.claim-checks', ['checks' => $ev['checks']])
                <p class="mt-2 text-xs text-gray-500">Hasil ini membantu pemeriksaan, bukan keputusan. Klaim tetap harus disetujui oleh pengguna lain yang berwenang.</p>
            </div>
        @endif

        <div>
            <label for="cc-c" class="block text-gray-600 mb-1">Catatan</label>
            <textarea id="cc-c" wire:model="catatan" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
        </div>
    @endif

    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showCreate', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Batal</button>
        <button @disabled(! $this->membership) class="px-4 py-2 font-medium text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-50 rounded-lg">Ajukan klaim</button>
    </div>
</form>
