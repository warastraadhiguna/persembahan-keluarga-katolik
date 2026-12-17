<form wire:submit="voidEntry" class="space-y-3 text-sm">
    <div>
        <label for="cv-a" class="block text-gray-600 mb-1">Alasan pembatalan</label>
        <input id="cv-a" wire:model="voidAlasan" type="text" class="w-full rounded-lg border-gray-300 text-sm">
        @error('voidAlasan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showVoid', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Kembali</button>
        <button class="px-4 py-2 font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Batalkan entri</button>
    </div>
</form>
