@php($fmt = \App\Services\Tabita\Format::class)
<div class="space-y-5">
    @include('livewire.tabita.partials.flash')

    @if ($this->lastCollection)
        <a href="{{ route('tabita.setoran', $this->lastCollection) }}" target="_blank"
            class="flex items-center justify-center rounded-lg bg-primary-600 hover:bg-primary-700 text-white font-semibold px-4 py-3 text-sm">
            Cetak tanda terima setoran {{ $this->lastCollection->nomor }}
        </a>
    @endif

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
        <div>
            <label for="cp-l" class="block text-gray-600 mb-1">Lingkungan <span class="text-red-500">*</span></label>
            <select id="cp-l" wire:model.live="lingkunganId" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">— Pilih —</option>
                @foreach ($this->lingkungans as $l) <option value="{{ $l->id }}">{{ $l->wilayah?->nama }} / {{ $l->nama }}</option> @endforeach
                <option value="0">Tanpa lingkungan</option>
            </select>
            @error('lingkunganId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="cp-p" class="block text-gray-600 mb-1">Nama penyetor <span class="text-red-500">*</span></label>
            <input id="cp-p" wire:model="nama_penyetor" type="text" placeholder="mis. Ketua lingkungan" class="w-full rounded-lg border-gray-300 text-sm">
            @error('nama_penyetor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="cp-t" class="block text-gray-600 mb-1">Tanggal setor</label>
            <input id="cp-t" wire:model="tanggal_bayar" type="date" class="w-full rounded-lg border-gray-300 text-sm">
            @error('tanggal_bayar') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="cp-m" class="block text-gray-600 mb-1">Metode</label>
            <select id="cp-m" wire:model="metode" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="tunai">Tunai</option><option value="transfer">Transfer</option>
            </select>
        </div>
    </div>

    @if ($lingkunganId !== '')
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-medium">Peserta</th>
                            <th class="px-4 py-2.5 text-left font-medium">Lunas s.d.</th>
                            <th class="px-4 py-2.5 text-left font-medium">Tunggakan</th>
                            <th class="px-4 py-2.5 text-left font-medium w-28">Bayar (bulan)</th>
                            <th class="px-4 py-2.5 text-left font-medium">Periode</th>
                            <th class="px-4 py-2.5 text-right font-medium">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($this->memberships as $m)
                            @php($s = $calc->summary($m))
                            @php($p = $this->previews[$m->id] ?? null)
                            <tr wire:key="cp-{{ $m->id }}" class="{{ $p && $p['error'] ? 'bg-red-50' : '' }}">
                                <td class="px-4 py-2.5">
                                    <p class="font-medium text-gray-800">{{ $m->family?->nama_kepala_keluarga }}</p>
                                    <p class="text-xs text-gray-400">{{ $m->nomor_anggota }} &bull; {{ $m->kategoriLabel() }}</p>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ $s['lunas_sampai_label'] }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap {{ $s['tunggakan_bulan'] ? 'text-red-600 font-medium' : 'text-gray-500' }}">{{ $s['tunggakan_bulan'] }} bln</td>
                                <td class="px-4 py-2.5">
                                    <label class="sr-only" for="cp-n-{{ $m->id }}">Jumlah bulan {{ $m->family?->nama_kepala_keluarga }}</label>
                                    <input id="cp-n-{{ $m->id }}" wire:model.live.debounce.400ms="jumlah.{{ $m->id }}" type="number" min="0" max="120" class="w-20 rounded-lg border-gray-300 text-sm">
                                </td>
                                <td class="px-4 py-2.5 text-xs">
                                    @if ($p)
                                        {{ \App\Services\Tabita\Format::rangeLabel(array_column($p['bulan'], 'ym')) }}
                                        @if ($p['error']) <p class="text-red-600">{{ $p['error'] }}</p> @endif
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $p ? $fmt::rupiah($p['total']) : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Tidak ada peserta aktif di lingkungan ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td colspan="5" class="px-4 py-3 text-right">Total setoran ({{ count($this->previews) }} peserta)</td>
                            <td class="px-4 py-3 text-right">{{ $fmt::rupiah(collect($this->previews)->sum('total')) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <form wire:submit="save" class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 grid grid-cols-1 md:grid-cols-3 gap-3 text-sm items-end">
            <div>
                <label for="cp-b" class="block text-gray-600 mb-1">Bukti setoran (opsional)</label>
                <input id="cp-b" wire:model="buktiFoto" type="file" accept="image/*" class="block w-full text-sm">
                @error('buktiFoto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="cp-c" class="block text-gray-600 mb-1">Catatan</label>
                <input id="cp-c" wire:model="catatan" type="text" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <button wire:loading.attr="disabled" @disabled(empty($this->previews))
                class="py-2.5 font-semibold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-50 rounded-lg">Simpan setoran</button>
        </form>
    @endif
</div>
