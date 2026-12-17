<form wire:submit="save" class="space-y-4 text-sm">
    {{-- Keluarga --}}
    @if ($this->selectedFamily)
        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-4 py-3">
            <div>
                <p class="font-medium text-gray-800">{{ $this->selectedFamily->nama_kepala_keluarga }}</p>
                <p class="text-xs text-gray-500">{{ $this->selectedFamily->kode_keluarga }} &bull; {{ $this->selectedFamily->lingkungan?->nama ?? 'Tanpa lingkungan' }}</p>
            </div>
            @unless ($editingId)
                <button type="button" wire:click="$set('familyId', null)" class="text-xs text-primary-600 hover:underline">Ganti</button>
            @endunless
        </div>
    @else
        <div>
            <label for="mf-fam" class="block text-gray-600 mb-1">Cari keluarga <span class="text-red-500">*</span></label>
            <input id="mf-fam" wire:model.live.debounce.300ms="familySearch" type="text" placeholder="Nama kepala keluarga, kode, atau no. HP"
                class="w-full rounded-lg border-gray-300 text-sm">
            @error('familyId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @if ($familySearch)
                <div class="mt-1 max-h-56 overflow-y-auto rounded-lg border border-gray-100 divide-y divide-gray-50">
                    @forelse ($this->familyResults as $f)
                        <button type="button" wire:click="selectFamily({{ $f->id }})" class="w-full px-3 py-2 text-left hover:bg-gray-50">
                            <span class="font-medium text-gray-800">{{ $f->nama_kepala_keluarga }}</span>
                            <span class="text-xs text-gray-500">{{ $f->kode_keluarga }} &bull; {{ $f->lingkungan?->nama ?? '-' }}</span>
                        </button>
                    @empty
                        <p class="px-3 py-2 text-gray-400">Tidak ditemukan (atau sudah terdaftar).</p>
                    @endforelse
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label for="mf-no" class="block text-gray-600 mb-1">No. anggota <span class="text-red-500">*</span></label>
            <input id="mf-no" wire:model="nomor_anggota" type="text" class="w-full rounded-lg border-gray-300 text-sm font-mono">
            @error('nomor_anggota') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="mf-mulai" class="block text-gray-600 mb-1">Tanggal mulai <span class="text-red-500">*</span></label>
            <input id="mf-mulai" wire:model="tanggal_mulai" type="date" class="w-full rounded-lg border-gray-300 text-sm">
            @error('tanggal_mulai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="mf-kat" class="block text-gray-600 mb-1">Kategori</label>
            <select id="mf-kat" wire:model="kategori" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="reguler">Reguler</option>
                <option value="klmtd">KLMTD (keringanan)</option>
            </select>
        </div>
    </div>

    @if ($editingId)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="mf-st" class="block text-gray-600 mb-1">Status</label>
                <select id="mf-st" wire:model.live="status" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option>
                </select>
            </div>
            @if ($status === 'nonaktif')
                <div>
                    <label for="mf-tn" class="block text-gray-600 mb-1">Tanggal nonaktif</label>
                    <input id="mf-tn" wire:model="tanggal_nonaktif" type="date" class="w-full rounded-lg border-gray-300 text-sm">
                    @error('tanggal_nonaktif') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="mf-al" class="block text-gray-600 mb-1">Alasan</label>
                    <input id="mf-al" wire:model="alasan_nonaktif" type="text" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            @endif
        </div>
    @endif

    {{-- Peserta individu --}}
    @if ($this->selectedFamily)
        <div class="rounded-lg border border-gray-100 p-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-medium text-gray-700">Peserta individu yang diikutsertakan</p>
                <a href="{{ route('keluarga.anggota', $this->selectedFamily) }}" target="_blank" class="text-xs text-primary-600 hover:underline">Kelola anggota keluarga &nearr;</a>
            </div>
            <p class="text-xs text-gray-500 mb-2">Dipakai bila kebijakan berbasis per orang. Pada basis per KK, seluruh anggota KK tercakup.</p>
            @forelse ($this->selectedFamily->members as $fm)
                <label class="flex items-center gap-2 py-1">
                    <input type="checkbox" wire:model="peserta" value="{{ $fm->id }}" class="rounded border-gray-300 text-primary-600" @disabled($fm->isDeceased())>
                    <span>{{ $fm->nama }} <span class="text-xs text-gray-400">{{ $fm->hubungan }} {{ $fm->isDeceased() ? '(meninggal)' : '' }}</span></span>
                </label>
            @empty
                <p class="text-xs text-amber-700">Belum ada data anggota keluarga.</p>
            @endforelse
            @if ($editingId)
                <div class="mt-2 flex items-center gap-2">
                    <label for="mf-tp" class="text-xs text-gray-600">Perubahan peserta berlaku mulai</label>
                    <input id="mf-tp" wire:model="tanggal_perubahan_peserta" type="date" class="rounded-lg border-gray-300 text-xs">
                </div>
            @endif
        </div>
    @endif

    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3">
        <label for="mf-lunas" class="block font-medium text-amber-900">Data lama: iuran sudah lunas sampai bulan</label>
        <p class="text-xs text-amber-800 mb-2">Isi hanya untuk memindahkan catatan manual. Bulan sejak tanggal mulai sampai bulan ini akan ditandai lunas (tanpa menambah kas, karena uangnya sudah termasuk saldo awal).</p>
        <input id="mf-lunas" wire:model="lunas_sampai" type="month" class="rounded-lg border-gray-300 text-sm">
        @error('lunas_sampai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="mf-cat" class="block text-gray-600 mb-1">Catatan</label>
        <textarea id="mf-cat" wire:model="catatan" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Batal</button>
        <button class="px-4 py-2 font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
    </div>
</form>
