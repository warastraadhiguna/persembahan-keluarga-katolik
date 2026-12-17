<form wire:submit="submitVoid" class="space-y-3 text-sm">
    <div>
        <label for="vr-n" class="block text-gray-600 mb-1">Catatan {{ $voidDecision === 'reject' ? '(wajib)' : '(opsional)' }}</label>
        <textarea id="vr-n" wire:model="voidNote" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
        @error('voidNote') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showVoidReview', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Kembali</button>
        <button class="px-4 py-2 font-medium text-white rounded-lg {{ $voidDecision === 'approve' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }}">
            {{ $voidDecision === 'approve' ? 'Setujui pembatalan' : 'Tolak pengajuan' }}</button>
    </div>
</form>
