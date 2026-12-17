@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-4">
    @include('livewire.tabita.partials.flash')

    @if (auth()->user()->isDeveloper())
        <div class="rounded-lg bg-gray-800 px-4 py-3 text-sm text-white">Anda masuk sebagai Developer: halaman ini hanya dapat dilihat, persetujuan dan penolakan tidak dapat dilakukan.</div>
    @endif

    <div class="rounded-lg bg-blue-50 border border-blue-100 px-4 py-3 text-sm text-blue-800">
        Pengajuan tidak dapat disetujui oleh orang yang mengajukannya (pemisahan fungsi input dan persetujuan).
    </div>

    <div class="flex gap-2">
        <button wire:click="$set('tab', 'klaim')" class="px-4 py-2 rounded-lg text-sm font-medium {{ $tab === 'klaim' ? 'bg-primary-600 text-white' : 'bg-white border border-gray-200 text-gray-700' }}">
            Klaim santunan ({{ $this->pendingClaims->count() }})</button>
        <button wire:click="$set('tab', 'batal')" class="px-4 py-2 rounded-lg text-sm font-medium {{ $tab === 'batal' ? 'bg-primary-600 text-white' : 'bg-white border border-gray-200 text-gray-700' }}">
            Pembatalan pembayaran ({{ $this->pendingVoids->count() }})</button>
    </div>

    @if ($tab === 'klaim')
        <div class="space-y-3">
            @forelse ($this->pendingClaims as $c)
                <div wire:key="pc-{{ $c->id }}" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono text-gray-500">{{ $c->nomor }} &bull; diajukan {{ $c->pengaju?->name }} {{ $c->created_at->format('d/m/Y H:i') }}</p>
                            <p class="font-semibold text-gray-800">Alm. {{ $c->member?->nama }} <span class="font-normal text-gray-500">— {{ $c->membership?->family?->nama_kepala_keluarga }} ({{ $c->membership?->nomor_anggota }})</span></p>
                            <p class="text-sm text-gray-500">Meninggal {{ $c->tanggal_meninggal->format('d/m/Y') }} &bull; Hak sesuai kebijakan: {{ $c->nominal_hak === null ? 'belum ditetapkan' : $fmt::rupiah($c->nominal_hak) }}</p>
                        </div>
                        @include('livewire.tabita.partials.kelayakan-badge', ['kelayakan' => $c->kelayakan])
                    </div>
                    @include('livewire.tabita.partials.claim-checks', ['checks' => $c->hasil_pemeriksaan])
                    <div class="mt-3 flex justify-end gap-2">
                        <button wire:click="reviewClaim({{ $c->id }}, 'reject')" class="px-3 py-1.5 text-xs font-semibold text-red-600 border border-red-200 hover:bg-red-50 rounded-lg">Tolak</button>
                        <button wire:click="reviewClaim({{ $c->id }}, 'approve')" class="px-3 py-1.5 text-xs font-semibold text-white bg-green-600 hover:bg-green-700 rounded-lg">Setujui</button>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-gray-100 p-10 text-center text-sm text-gray-400">Tidak ada klaim yang menunggu persetujuan.</div>
            @endforelse
        </div>
    @else
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-medium">Kwitansi</th>
                        <th class="px-4 py-2.5 text-left font-medium">Peserta</th>
                        <th class="px-4 py-2.5 text-left font-medium">Periode &amp; total</th>
                        <th class="px-4 py-2.5 text-left font-medium">Alasan</th>
                        <th class="px-4 py-2.5 text-left font-medium">Diajukan</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($this->pendingVoids as $p)
                        <tr wire:key="pv-{{ $p->id }}">
                            <td class="px-4 py-3 font-mono text-xs">{{ $p->nomor }}<p class="font-sans text-gray-400">{{ $p->tanggal_bayar->format('d/m/Y') }} &bull; {{ $p->petugas?->name }}</p></td>
                            <td class="px-4 py-3">{{ $p->membership?->family?->nama_kepala_keluarga }}</td>
                            <td class="px-4 py-3">{{ $p->periode_label }}<p class="text-xs text-gray-500">{{ $fmt::rupiah($p->total) }}</p></td>
                            <td class="px-4 py-3 max-w-xs">{{ $p->batal_alasan }}</td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">{{ $p->pengajuBatal?->name }}<p class="text-gray-400">{{ $p->batal_diajukan_at?->format('d/m/Y H:i') }}</p></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button wire:click="reviewVoid({{ $p->id }}, 'reject')" class="px-3 py-1 text-xs font-semibold text-red-600 border border-red-200 rounded-lg">Tolak</button>
                                <button wire:click="reviewVoid({{ $p->id }}, 'approve')" class="px-3 py-1 text-xs font-semibold text-white bg-green-600 rounded-lg">Setujui</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Tidak ada pengajuan pembatalan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @include('livewire.tabita.partials.modal', ['show' => 'showVoidReview', 'title' => $voidDecision === 'approve' ? 'Setujui pembatalan' : 'Tolak pembatalan', 'body' => 'livewire.tabita.partials.void-review-form'])
    @include('livewire.tabita.partials.modal', ['show' => 'showClaimReview', 'title' => $claimDecision === 'approve' ? 'Setujui klaim' : 'Tolak klaim', 'body' => 'livewire.tabita.partials.claim-review-form'])
</div>
