<form wire:submit="save" class="space-y-3 text-sm">
    <div>
        <label class="block text-gray-600 mb-1" for="fm-nama">Nama <span class="text-red-500">*</span></label>
        <input id="fm-nama" wire:model="nama" type="text" class="w-full rounded-lg border-gray-300 text-sm">
        @error('nama') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-gray-600 mb-1" for="fm-hub">Hubungan</label>
            <select id="fm-hub" wire:model="hubungan" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">—</option>
                @foreach (\App\Models\FamilyMember::HUBUNGAN as $h) <option value="{{ $h }}">{{ $h }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="block text-gray-600 mb-1" for="fm-jk">Jenis kelamin</label>
            <select id="fm-jk" wire:model="jenis_kelamin" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">—</option><option value="L">Laki-laki</option><option value="P">Perempuan</option>
            </select>
        </div>
        <div>
            <label class="block text-gray-600 mb-1" for="fm-lahir">Tanggal lahir</label>
            <input id="fm-lahir" wire:model="tanggal_lahir" type="date" class="w-full rounded-lg border-gray-300 text-sm">
            @error('tanggal_lahir') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-gray-600 mb-1" for="fm-hp">No. HP</label>
            <input id="fm-hp" wire:model="no_hp" type="text" class="w-full rounded-lg border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-gray-600 mb-1" for="fm-mati">Tanggal meninggal</label>
            <input id="fm-mati" wire:model="tanggal_meninggal" type="date" class="w-full rounded-lg border-gray-300 text-sm">
            @error('tanggal_meninggal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-gray-600 mb-1" for="fm-cat">Catatan</label>
            <input id="fm-cat" wire:model="catatan" type="text" class="w-full rounded-lg border-gray-300 text-sm">
        </div>
    </div>
    <div class="flex justify-end gap-2 pt-2">
        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Batal</button>
        <button class="px-4 py-2 font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
    </div>
</form>
