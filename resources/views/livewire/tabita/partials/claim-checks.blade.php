<ul class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
    @foreach ($checks as $ck)
        @php($icon = ['ok' => ['✓', 'text-green-700 bg-green-50', 'Terpenuhi'], 'gagal' => ['✗', 'text-red-700 bg-red-50', 'Tidak terpenuhi'], 'cek' => ['?', 'text-amber-800 bg-amber-50', 'Perlu verifikasi']][$ck['hasil']] ?? ['•', '', ''])
        <li class="flex gap-2 rounded-lg px-3 py-2 {{ $icon[1] }}">
            <span class="font-bold" aria-label="{{ $icon[2] }}">{{ $icon[0] }}</span>
            <span><span class="font-medium">{{ $ck['label'] }}:</span> {{ $ck['detail'] }}</span>
        </li>
    @endforeach
</ul>
