@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-5">
    @include('livewire.tabita.partials.flash')

    @if ($this->lastPayment)
        @php($lp = $this->lastPayment)
        <div class="flex flex-col sm:flex-row gap-2">
            <a href="{{ route('tabita.kwitansi', $lp) }}" target="_blank"
                class="flex-1 inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white font-semibold px-4 py-3 text-sm">
                Cetak kwitansi {{ $lp->nomor }}
            </a>
            @if ($wa = $this->waLink($lp))
                <a href="{{ $wa }}" target="_blank" rel="noopener"
                    class="flex-1 inline-flex items-center justify-center gap-2 rounded-lg bg-green-500 hover:bg-green-600 text-white font-semibold px-4 py-3 text-sm">
                    Kirim tanda terima via WhatsApp
                </a>
            @endif
        </div>
    @endif

    @if (! $this->membership)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl">
            <h2 class="text-base font-semibold text-gray-800 mb-1">Cari peserta</h2>
            <p class="text-xs text-gray-500 mb-4">Scan QR keluarga, atau cari nama / no. anggota / no. HP.</p>

            <input wire:model="qrInput" wire:keydown.enter="lookupByToken" type="text" autofocus aria-label="Scan QR keluarga"
                placeholder="Scan QR keluarga di sini..."
                class="w-full px-3 py-3 text-base border-2 border-dashed border-gray-300 rounded-lg focus:ring-primary-500 focus:border-primary-500">
            @error('qrInput') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

            <div x-data="{ scanning: false, err: null }" class="mt-3">
                <input x-ref="cam" type="file" accept="image/*" capture="environment" class="hidden"
                    @change="const f = $event.target.files[0]; if (!f) return; scanning = true; err = null;
                        window.__scanQrFromFile(f).then(t => { scanning = false; $wire.handleQrScanned(t); })
                        .catch(() => { scanning = false; err = 'QR tidak terbaca, coba foto ulang.'; }); $event.target.value = '';">
                <button type="button" @click="$refs.cam.click()" :disabled="scanning"
                    class="w-full bg-primary-600 hover:bg-primary-700 disabled:opacity-50 text-white text-sm font-medium px-4 py-2.5 rounded-lg"
                    x-text="scanning ? 'Membaca QR...' : 'Scan dengan kamera HP'"></button>
                <p x-show="err" x-text="err" class="mt-2 text-xs text-red-500 text-center"></p>
            </div>

            <div class="mt-5">
                <label for="rp-search" class="sr-only">Cari peserta</label>
                <input id="rp-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama, no. anggota, atau no. HP..."
                    class="w-full rounded-lg border-gray-300 text-base py-3">
                @if ($search)
                    <div class="mt-2 border border-gray-100 rounded-xl divide-y divide-gray-50">
                        @forelse ($this->results as $r)
                            <button type="button" wire:click="select({{ $r->id }})" class="w-full text-left px-4 py-3 hover:bg-gray-50">
                                <p class="font-medium text-gray-800">{{ $r->family?->nama_kepala_keluarga }}
                                    @if ($r->status === 'nonaktif') <span class="text-xs text-gray-500">(nonaktif)</span> @endif</p>
                                <p class="text-sm text-gray-400">{{ $r->nomor_anggota }} &bull; {{ $r->family?->lingkungan?->nama ?? '-' }}</p>
                            </button>
                        @empty
                            <p class="px-4 py-3 text-gray-400">Tidak ditemukan.</p>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>
    @else
        @php($m = $this->membership)
        @php($s = $calc->summary($m))
        @php($paid = $calc->paidMap($m))
        <div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
            <div class="xl:col-span-3 space-y-5">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-mono text-gray-500">{{ $m->nomor_anggota }}</p>
                            <h2 class="text-lg font-semibold text-gray-800">{{ $m->family?->nama_kepala_keluarga }}</h2>
                            <p class="text-sm text-gray-500">{{ $m->family?->lingkungan?->wilayah?->nama }} &bull; {{ $m->family?->lingkungan?->nama ?? 'Tanpa lingkungan' }}
                                &bull; mulai {{ $m->tanggal_mulai->format('d/m/Y') }} &bull; {{ $m->kategoriLabel() }}</p>
                            @if ($m->status === 'nonaktif')
                                <p class="mt-1 text-sm font-medium text-red-600">Nonaktif sejak {{ $m->tanggal_nonaktif?->format('d/m/Y') }}</p>
                            @endif
                        </div>
                        <button wire:click="clear" class="text-sm text-primary-600 hover:underline">Ganti peserta</button>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                        <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Lunas s.d.</dt><dd class="font-semibold">{{ $s['lunas_sampai_label'] }}</dd></div>
                        <div class="rounded-lg {{ $s['tunggakan_bulan'] ? 'bg-red-50' : 'bg-gray-50' }} p-3"><dt class="text-xs text-gray-500">Tunggakan</dt>
                            <dd class="font-semibold {{ $s['tunggakan_bulan'] ? 'text-red-700' : '' }}">{{ $s['tunggakan_bulan'] }} bln &bull; {{ $fmt::rupiah($s['tunggakan_nominal']) }}</dd></div>
                        <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Dibayar di muka</dt><dd class="font-semibold">{{ $s['di_muka_bulan'] }} bln</dd></div>
                        <div class="rounded-lg bg-gray-50 p-3"><dt class="text-xs text-gray-500">Iuran bulan ini</dt><dd class="font-semibold">{{ $s['iuran_bulan_ini'] === null ? '—' : $fmt::rupiah($s['iuran_bulan_ini']) }}</dd></div>
                    </dl>

                    <div class="mt-5 space-y-2 overflow-x-auto">
                        @foreach ([$tahun - 1, $tahun, $tahun + 1] as $th)
                            <div class="flex items-center gap-1">
                                <span class="w-12 text-xs font-medium text-gray-500">{{ $th }}</span>
                                @foreach ($calc->yearStatuses($m, $th, $paid) as $b => $st)
                                    <div class="flex flex-col items-center">
                                        <span class="text-[10px] text-gray-400">{{ $fmt::BULAN_PENDEK[$b] }}</span>
                                        @include('livewire.tabita.partials.status-cell', ['status' => $st])
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3">@include('livewire.tabita.partials.legend')</div>
                </div>
            </div>

            <form wire:submit="save" class="xl:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4 text-sm self-start">
                <h3 class="font-semibold text-gray-800">Catat pembayaran</h3>
                <div>
                    <label for="rp-n" class="block text-gray-600 mb-1">Jumlah bulan dibayar</label>
                    <div class="flex flex-wrap gap-2 mb-2">
                        @foreach ([1, 3, 6, 12] as $n)
                            <button type="button" wire:click="setJumlah({{ $n }})"
                                class="px-3 py-1.5 rounded-lg border text-sm {{ $jumlahBulan === $n ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 text-gray-700 hover:bg-gray-50' }}">{{ $n }} bln</button>
                        @endforeach
                        @if ($s['tunggakan_bulan'] > 1)
                            <button type="button" wire:click="setJumlah({{ $s['tunggakan_bulan'] }})" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50">Lunasi tunggakan ({{ $s['tunggakan_bulan'] }})</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="rp-n" wire:model.live.debounce.400ms="jumlahBulan" type="number" min="1" max="120" class="w-24 rounded-lg border-gray-300 text-sm">
                        <span class="text-gray-700">bulan</span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">Bulan diisi otomatis, mulai dari tunggakan paling lama. Bila tidak ada tunggakan, dihitung sebagai bayar di muka.</p>
                    @error('jumlahBulan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                @if ($p = $this->preview)
                    <div class="rounded-lg border border-gray-100">
                        <ul class="max-h-48 overflow-y-auto divide-y divide-gray-50">
                            @foreach ($p['bulan'] as $row)
                                <li class="flex justify-between px-3 py-1.5"><span>{{ $row['label'] }}</span>
                                    <span class="{{ $row['nominal'] === null || $row['nominal'] <= 0 ? 'text-red-600' : '' }}">{{ $row['nominal'] === null ? 'tidak ada kebijakan' : $fmt::rupiah($row['nominal']) }}</span></li>
                            @endforeach
                        </ul>
                        <div class="flex justify-between px-3 py-2 bg-gray-50 font-semibold"><span>Total</span><span>{{ $fmt::rupiah($p['total']) }}</span></div>
                    </div>
                    @if ($p['error']) <p class="text-xs text-red-600">{{ $p['error'] }}</p> @endif
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="rp-tgl" class="block text-gray-600 mb-1">Tanggal bayar</label>
                        <input id="rp-tgl" wire:model="tanggal_bayar" type="date" class="w-full rounded-lg border-gray-300 text-sm">
                        @error('tanggal_bayar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="rp-met" class="block text-gray-600 mb-1">Metode</label>
                        <select id="rp-met" wire:model.live="metode" class="w-full rounded-lg border-gray-300 text-sm">
                            <option value="tunai">Tunai</option><option value="transfer">Transfer</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="rp-bukti" class="block text-gray-600 mb-1">Bukti {{ $metode === 'transfer' ? 'transfer' : 'pembayaran' }} (foto, opsional)</label>
                    <input id="rp-bukti" wire:model="buktiFoto" type="file" accept="image/*" class="block w-full text-sm">
                    @error('buktiFoto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rp-cat" class="block text-gray-600 mb-1">Catatan</label>
                    <input id="rp-cat" wire:model="catatan" type="text" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <button wire:loading.attr="disabled" @disabled($this->preview['error'] ?? false)
                    class="w-full py-3 font-semibold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-50 rounded-lg">
                    Simpan &amp; buat kwitansi
                </button>
            </form>
        </div>
    @endif
</div>
