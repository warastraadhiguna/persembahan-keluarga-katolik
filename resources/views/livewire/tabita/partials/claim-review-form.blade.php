<form wire:submit="submitClaim" class="space-y-3 text-sm">
    @if ($c = $this->reviewedClaim)
        <p class="text-gray-700">{{ $c->nomor }} — alm. <span class="font-medium">{{ $c->member?->nama }}</span> ({{ $c->membership?->family?->nama_kepala_keluarga }})</p>
        @if ($claimDecision === 'approve')
            @if ($c->kelayakan !== 'layak')
                <p class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-amber-800">Hasil pemeriksaan: <b>{{ \App\Models\Tabita\Claim::kelayakanLabel($c->kelayakan) }}</b>. Tuliskan dasar verifikasi manual (mis. SK, buku iuran manual, keputusan pengurus).</p>
            @endif
            @if (! empty($c->komponen))
                <ul class="rounded-lg border border-gray-100 divide-y divide-gray-50">
                    @foreach ($c->komponen as $k)
                        <li class="flex justify-between px-3 py-1.5"><span>{{ $k['nama'] }}</span><span>{{ \App\Services\Tabita\Format::rupiah($k['nominal']) }}</span></li>
                    @endforeach
                </ul>
            @endif
            <div>
                <label for="cr-n" class="block text-gray-600 mb-1">Nominal disetujui (Rp)</label>
                <input id="cr-n" wire:model="nominal" type="number" min="1" class="w-48 rounded-lg border-gray-300 text-sm">
                @error('nominal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif
        <div>
            <label for="cr-c" class="block text-gray-600 mb-1">{{ $claimDecision === 'approve' ? 'Catatan verifikasi' : 'Alasan penolakan' }}</label>
            <textarea id="cr-c" wire:model="claimNote" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
            @error('claimNote') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @endif
    <div class="flex justify-end gap-2">
        <button type="button" wire:click="$set('showClaimReview', false)" class="px-4 py-2 text-gray-600 border border-gray-200 rounded-lg">Kembali</button>
        <button class="px-4 py-2 font-medium text-white rounded-lg {{ $claimDecision === 'approve' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }}">
            {{ $claimDecision === 'approve' ? 'Setujui klaim' : 'Tolak klaim' }}</button>
    </div>
</form>
