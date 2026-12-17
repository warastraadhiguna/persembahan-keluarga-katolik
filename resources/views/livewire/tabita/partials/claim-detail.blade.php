@php($fmt = \App\Services\Tabita\Format::class)
@if ($c = $this->detail)
    <div class="space-y-4 text-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-gray-500">{{ $c->nomor }} &bull; {{ \App\Models\Tabita\Claim::statusLabel($c->status) }}</p>
                <p class="text-base font-semibold text-gray-800">Alm. {{ $c->member?->nama }}</p>
                <p class="text-gray-500">{{ $c->membership?->family?->nama_kepala_keluarga }} ({{ $c->membership?->nomor_anggota }}) &bull; meninggal {{ $c->tanggal_meninggal->format('d/m/Y') }}</p>
                @if ($c->nama_pelapor) <p class="text-gray-500">Pelapor: {{ $c->nama_pelapor }} {{ $c->hp_pelapor }}</p> @endif
            </div>
            @include('livewire.tabita.partials.kelayakan-badge', ['kelayakan' => $c->kelayakan])
        </div>

        <div>
            <p class="font-medium text-gray-700">Pemeriksaan saat diajukan <span class="font-normal text-gray-400">(kebijakan: {{ $c->policy?->nama ?? '—' }})</span></p>
            @include('livewire.tabita.partials.claim-checks', ['checks' => $c->hasil_pemeriksaan])
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Diajukan</dt><dd>{{ $c->pengaju?->name }}<br><span class="text-xs text-gray-400">{{ $c->created_at->format('d/m/Y H:i') }}</span></dd></div>
            <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Ditinjau</dt>
                <dd>{{ $c->peninjau?->name ?? '—' }}@if ($c->ditinjau_at)<br><span class="text-xs text-gray-400">{{ $c->ditinjau_at->format('d/m/Y H:i') }}</span>@endif
                    @if ($c->nominal_disetujui) <br><span class="font-semibold">{{ $fmt::rupiah($c->nominal_disetujui) }}</span> @endif</dd></div>
            <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Dicairkan</dt>
                <dd>{{ $c->pencair?->name ?? '—' }}@if ($c->tanggal_cair)<br><span class="text-xs text-gray-400">{{ $c->tanggal_cair->format('d/m/Y') }} &bull; {{ $c->metode_cair }} &bull; {{ $c->nama_penerima }}</span>@endif
                    @if ($c->bukti_cair) <br><a href="{{ asset('storage/' . $c->bukti_cair) }}" target="_blank" class="text-xs text-primary-600 hover:underline">Lihat bukti</a> @endif</dd></div>
        </dl>
        @if ($c->catatan_peninjau) <p class="rounded-lg bg-gray-50 px-3 py-2"><span class="text-gray-500">Catatan peninjau:</span> {{ $c->catatan_peninjau }}</p> @endif
        @if ($c->catatan) <p class="rounded-lg bg-gray-50 px-3 py-2"><span class="text-gray-500">Catatan pengajuan:</span> {{ $c->catatan }}</p> @endif

        @if ($c->status === 'disetujui' && auth()->user()->canAccessMenu('tabita-kas'))
            <form wire:submit="disburse" class="rounded-lg border border-green-200 bg-green-50 p-4 space-y-3">
                <p class="font-medium text-green-900">Catat pencairan {{ $fmt::rupiah($c->nominal_disetujui) }}</p>
                @if ($saldo < (float) $c->nominal_disetujui)
                    <p class="text-xs font-medium text-red-700">Perhatian: saldo kas Tabita saat ini {{ $fmt::rupiah($saldo) }}, lebih kecil dari nominal santunan.</p>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div><label for="dc-t" class="block text-gray-600 mb-1">Tanggal cair</label><input id="dc-t" wire:model="tanggal_cair" type="date" class="w-full rounded-lg border-gray-300 text-sm"></div>
                    <div><label for="dc-m" class="block text-gray-600 mb-1">Metode</label>
                        <select id="dc-m" wire:model="metode_cair" class="w-full rounded-lg border-gray-300 text-sm"><option value="transfer">Transfer</option><option value="tunai">Tunai</option></select></div>
                    <div><label for="dc-p" class="block text-gray-600 mb-1">Nama penerima</label><input id="dc-p" wire:model="nama_penerima" type="text" class="w-full rounded-lg border-gray-300 text-sm"></div>
                </div>
                @error('nama_penerima') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('tanggal_cair') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div><label for="dc-b" class="block text-gray-600 mb-1">Bukti pencairan (opsional)</label><input id="dc-b" wire:model="buktiCair" type="file" accept="image/*" class="block text-sm"></div>
                <div class="flex justify-end"><button class="px-4 py-2 font-medium text-white bg-green-600 hover:bg-green-700 rounded-lg">Catat pencairan</button></div>
            </form>
        @endif
    </div>
@endif
