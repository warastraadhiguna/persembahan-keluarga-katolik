<form wire:submit="save" class="space-y-4 text-sm">
    @if ($this->editingLocked)
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
            <b>Kebijakan ini terkunci</b> karena sudah berlaku. Status, tanggal mulai, basis, dan tarif tidak bisa diubah, supaya perhitungan iuran tetap benar.
            Untuk mengganti tarif, gunakan <b>Salin jadi draf</b>, atur tanggal berlaku barunya, lalu sahkan sebagai kebijakan baru.
            Nama, masa tunggu, batas tunggakan, komponen santunan, dan catatan masih bisa diubah.
        </div>
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="sm:col-span-2">
            <label for="pf-n" class="block text-gray-600 mb-1">Nama kebijakan</label>
            <input id="pf-n" wire:model="nama" type="text" placeholder="mis. SK No. ... / Skema per orang 2027" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500">
            @error('nama') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pf-st" class="block text-gray-600 mb-1">Status</label>
            <select id="pf-st" wire:model="status" @disabled($this->editingLocked) class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500"><option value="draf">Draf (usulan)</option><option value="berlaku">Berlaku (sudah disahkan)</option></select>
            @error('status') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pf-b" class="block text-gray-600 mb-1">Basis iuran</label>
            <select id="pf-b" wire:model="basis" @disabled($this->editingLocked) class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500"><option value="kk">Per KK</option><option value="individu">Per orang (peserta individu)</option></select>
            @error('basis') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pf-tr" class="block text-gray-600 mb-1">Tarif reguler / bulan</label>
            <input id="pf-tr" wire:model="tarif_reguler" @disabled($this->editingLocked) type="number" min="0" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500">
            @error('tarif_reguler') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pf-tk" class="block text-gray-600 mb-1">Tarif KLMTD / bulan</label>
            <input id="pf-tk" wire:model="tarif_klmtd" @disabled($this->editingLocked) type="number" min="0" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500">
            @error('tarif_klmtd') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pf-bm" class="block text-gray-600 mb-1">Berlaku mulai</label>
            <input id="pf-bm" wire:model="berlaku_mulai" @disabled($this->editingLocked) type="date" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500">
            @error('berlaku_mulai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pf-mt" class="block text-gray-600 mb-1">Masa tunggu (bulan)</label>
            <input id="pf-mt" wire:model="masa_tunggu_bulan" type="number" min="0" placeholder="kosong = belum ditetapkan" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500">
        </div>
        <div>
            <label for="pf-mk" class="block text-gray-600 mb-1">Batas tunggakan saat klaim (bulan)</label>
            <input id="pf-mk" wire:model="maks_tunggakan_bulan" type="number" min="0" placeholder="kosong = belum ditetapkan" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500">
        </div>
    </div>

    <div class="rounded-lg border border-gray-100 p-3">
        <div class="flex items-center justify-between mb-2">
            <p class="font-medium text-gray-700">Komponen santunan</p>
            <button type="button" wire:click="addKomponen" class="text-xs text-primary-600 hover:underline">+ Tambah komponen</button>
        </div>
        @forelse ($komponen as $i => $k)
            <div class="flex gap-2 mb-2" wire:key="k-{{ $i }}">
                <label class="sr-only" for="pf-kn-{{ $i }}">Nama komponen</label>
                <input id="pf-kn-{{ $i }}" wire:model="komponen.{{ $i }}.nama" type="text" placeholder="Nama komponen" class="flex-1 rounded-lg border-gray-300 text-sm">
                <label class="sr-only" for="pf-kv-{{ $i }}">Nominal</label>
                <input id="pf-kv-{{ $i }}" wire:model="komponen.{{ $i }}.nominal" type="number" min="0" placeholder="Nominal" class="w-36 rounded-lg border-gray-300 text-sm">
                <button type="button" wire:click="removeKomponen({{ $i }})" class="px-2 text-red-600" aria-label="Hapus komponen">&times;</button>
            </div>
            @error("komponen.$i.nama") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error("komponen.$i.nominal") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
        @empty
            <p class="text-xs text-amber-700">Belum ada komponen: santunan dianggap belum ditetapkan.</p>
        @endforelse
    </div>

    <div>
        <label for="pf-c" class="block text-gray-600 mb-1">Catatan / dasar (mis. nomor SK)</label>
        <textarea id="pf-c" wire:model="catatan" rows="2" class="w-full rounded-lg border-gray-300 text-sm disabled:bg-gray-100 disabled:text-gray-500"></textarea>
    </div>

    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Batal</button>
        <button class="px-4 py-2 font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
    </div>
</form>
