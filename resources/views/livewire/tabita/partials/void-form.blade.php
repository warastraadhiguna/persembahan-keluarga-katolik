<form wire:submit="requestVoid" class="space-y-3 text-sm">
    <p class="text-gray-600">Pembatalan baru berlaku setelah disetujui oleh pengguna lain yang berwenang. Setelah disetujui, bulan-bulan pada kwitansi ini kembali berstatus belum dibayar dan kas dikoreksi.</p>
    <div>
        <label for="vf-a" class="block text-gray-600 mb-1">Alasan <span class="text-red-500">*</span></label>
        <textarea id="vf-a" wire:model="alasan" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
        @error('alasan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showVoid', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Batal</button>
        <button class="px-4 py-2 font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">Kirim pengajuan</button>
    </div>
</form>
