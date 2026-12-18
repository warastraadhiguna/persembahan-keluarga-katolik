@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-5">
    @include('livewire.tabita.partials.flash')

    <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900 space-y-1">
        <p><b>Hanya kebijakan berstatus "Berlaku" yang dipakai</b> untuk menghitung iuran dan kelayakan klaim, mulai tanggal berlakunya. Status "Draf" untuk menyimpan dan menyimulasikan usulan yang belum disahkan.</p>
        <p>Kolom yang dikosongkan (masa tunggu, batas tunggakan, komponen santunan) dianggap <b>belum ditetapkan</b>: klaim akan ditandai "perlu verifikasi".</p>
        <p>Iuran yang sudah dibayar tetap memakai nominal saat dibayar, walaupun kebijakan diubah.</p>
    </div>

    <div class="flex items-center justify-between">
        <p class="text-sm text-gray-600">Kebijakan bulan ini: <b>{{ $current?->nama ?? 'Tidak ada' }}</b></p>
        <button wire:click="create" class="px-4 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg">+ Kebijakan baru</button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @foreach ($this->policies as $p)
            <div wire:key="pol-{{ $p->id }}" class="bg-white rounded-xl border {{ $p->status === 'berlaku' ? 'border-primary-200' : 'border-dashed border-gray-300' }} shadow-sm p-5 text-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-gray-800">{{ $p->nama }}</p>
                        <p class="text-xs text-gray-500">Berlaku mulai {{ $p->berlaku_mulai->format('d/m/Y') }} &bull; dipakai {{ $this->usage[$p->id] ?? 0 }} periode iuran</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $p->status === 'berlaku' ? 'bg-primary-100 text-primary-700' : 'bg-gray-100 text-gray-600' }}">{{ $p->status === 'berlaku' ? 'Berlaku' : 'Draf' }}@if ($p->isLocked()) &#128274;@endif</span>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1">
                    <dt class="text-gray-500">Basis</dt><dd>{{ $p->basisLabel() }}</dd>
                    <dt class="text-gray-500">Tarif reguler</dt><dd>{{ $fmt::rupiah($p->tarif_reguler) }} / {{ $p->isPerIndividu() ? 'orang' : 'KK' }} / bln</dd>
                    <dt class="text-gray-500">Tarif KLMTD</dt><dd>{{ $fmt::rupiah($p->tarif_klmtd) }}</dd>
                    <dt class="text-gray-500">Masa tunggu</dt><dd>{!! $p->masa_tunggu_bulan === null ? '<span class="text-amber-700">belum ditetapkan</span>' : $p->masa_tunggu_bulan . ' bulan' !!}</dd>
                    <dt class="text-gray-500">Batas tunggakan</dt><dd>{!! $p->maks_tunggakan_bulan === null ? '<span class="text-amber-700">belum ditetapkan</span>' : $p->maks_tunggakan_bulan . ' bulan' !!}</dd>
                    <dt class="text-gray-500">Santunan</dt>
                    <dd>
                        @forelse ($p->santunan_komponen ?? [] as $k) <span class="block">{{ $k['nama'] }}: {{ $fmt::rupiah($k['nominal']) }}</span>
                        @empty <span class="text-amber-700">belum ditetapkan</span> @endforelse
                        @if ($p->santunanTotal()) <span class="block font-semibold">Total {{ $fmt::rupiah($p->santunanTotal()) }}</span> @endif
                    </dd>
                </dl>
                @if ($p->catatan) <p class="mt-3 text-xs text-gray-500">{{ $p->catatan }}</p> @endif
                <div class="mt-3 flex gap-3 text-xs font-medium">
                    <button wire:click="edit({{ $p->id }})" class="text-primary-600 hover:underline">Ubah</button>
                    <button wire:click="duplicate({{ $p->id }})" class="text-gray-600 hover:underline">Salin jadi draf</button>
                    <button wire:click="$set('simPolicyId', '{{ $p->id }}')" class="text-gray-600 hover:underline">Simulasikan</button>
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-sm">
        <h3 class="font-semibold text-gray-800">Simulasi kecukupan iuran</h3>
        <p class="text-xs text-gray-500 mb-3">Perkiraan sederhana per bulan: iuran dari peserta dibandingkan santunan untuk sejumlah kematian. Saat ini tercatat {{ $individuTerdaftar }} peserta individu aktif.</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div><label for="sim-p" class="block text-xs text-gray-500 mb-1">Kebijakan</label>
                <select id="sim-p" wire:model.live="simPolicyId" class="w-full rounded-lg border-gray-300 text-sm">
                    @foreach ($this->policies as $p) <option value="{{ $p->id }}">{{ $p->nama }}</option> @endforeach
                </select></div>
            <div><label for="sim-r" class="block text-xs text-gray-500 mb-1">Peserta reguler ({{ $this->simulation['satuan'] ?? 'KK' }})</label>
                <input id="sim-r" wire:model.live.debounce.400ms="simPeserta" type="number" min="0" class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label for="sim-k" class="block text-xs text-gray-500 mb-1">Peserta KLMTD</label>
                <input id="sim-k" wire:model.live.debounce.400ms="simPesertaKlmtd" type="number" min="0" class="w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label for="sim-m" class="block text-xs text-gray-500 mb-1">Kematian per bulan</label>
                <input id="sim-m" wire:model.live.debounce.400ms="simKematian" type="number" min="0" step="0.5" class="w-full rounded-lg border-gray-300 text-sm"></div>
        </div>
        @if ($sim = $this->simulation)
            <dl class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Iuran / bulan</dt><dd class="font-semibold">{{ $fmt::rupiah($sim['iuran_bulan']) }}</dd><dd class="text-xs text-gray-500">{{ $fmt::rupiah($sim['iuran_tahun']) }} / tahun</dd></div>
                <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Santunan / bulan</dt><dd class="font-semibold">{{ $fmt::rupiah($sim['santunan']) }}</dd></div>
                <div class="rounded-lg {{ $sim['selisih'] < 0 ? 'bg-red-50' : 'bg-green-50' }} p-3"><dt class="text-xs text-gray-500">Selisih / bulan</dt><dd class="font-semibold {{ $sim['selisih'] < 0 ? 'text-red-700' : 'text-green-700' }}">{{ $fmt::rupiah($sim['selisih']) }}</dd></div>
                <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Titik impas</dt><dd class="font-semibold">{{ $sim['impas_peserta'] === null ? '—' : number_format($sim['impas_peserta'], 0, ',', '.') . ' ' . $sim['satuan'] . ' reguler' }}</dd></div>
            </dl>
            <p class="mt-2 text-xs text-gray-500">Belum memperhitungkan tunggakan, biaya operasional, dan bunga. Jumlah peserta diisi otomatis dari data KK aktif; ubah sesuai skenario.</p>
        @endif
    </div>

    @include('livewire.tabita.partials.modal', ['show' => 'showForm', 'title' => $editingId ? 'Ubah kebijakan' : 'Kebijakan baru', 'body' => 'livewire.tabita.partials.policy-form', 'wide' => true])
</div>
