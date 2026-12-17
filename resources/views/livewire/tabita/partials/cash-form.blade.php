<form wire:submit="save" class="space-y-3 text-sm">
    <p class="text-xs text-gray-500">Iuran dan santunan tercatat otomatis. Gunakan entri manual untuk saldo awal, bunga/jasa giro, biaya bank, dan lain-lain.</p>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="cf-k" class="block text-gray-600 mb-1">Kategori</label>
            <select id="cf-k" wire:model.live="kategori" class="w-full rounded-lg border-gray-300 text-sm">
                @foreach (\App\Models\Tabita\CashEntry::KATEGORI_MANUAL as $k) <option value="{{ $k }}">{{ \App\Models\Tabita\CashEntry::KATEGORI[$k] }}</option> @endforeach
            </select>
            @error('kategori') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="cf-j" class="block text-gray-600 mb-1">Jenis</label>
            <select id="cf-j" wire:model="jenis" class="w-full rounded-lg border-gray-300 text-sm"><option value="masuk">Masuk</option><option value="keluar">Keluar</option></select>
        </div>
        <div>
            <label for="cf-t" class="block text-gray-600 mb-1">Tanggal</label>
            <input id="cf-t" wire:model="tanggal" type="date" class="w-full rounded-lg border-gray-300 text-sm">
            @error('tanggal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="cf-m" class="block text-gray-600 mb-1">Metode</label>
            <select id="cf-m" wire:model="metode" class="w-full rounded-lg border-gray-300 text-sm"><option value="transfer">Transfer / rekening</option><option value="tunai">Tunai</option></select>
        </div>
    </div>
    <div>
        <label for="cf-u" class="block text-gray-600 mb-1">Uraian</label>
        <input id="cf-u" wire:model="uraian" type="text" class="w-full rounded-lg border-gray-300 text-sm">
        @error('uraian') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="cf-n" class="block text-gray-600 mb-1">Nominal (Rp)</label>
        <input id="cf-n" wire:model="nominal" type="number" min="1" class="w-full rounded-lg border-gray-300 text-sm">
        @error('nominal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Batal</button>
        <button class="px-4 py-2 font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">Simpan</button>
    </div>
</form>
