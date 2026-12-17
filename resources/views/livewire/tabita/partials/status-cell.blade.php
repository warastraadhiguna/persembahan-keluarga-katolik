@php
    $map = [
        'lunas'   => ['L', 'bg-green-100 text-green-800', 'Lunas'],
        'dimuka'  => ['L', 'bg-sky-100 text-sky-800 ring-1 ring-inset ring-sky-300', 'Lunas (dibayar di muka)'],
        'tunggak' => ['T', 'bg-red-100 text-red-700 font-bold', 'Tunggakan'],
        'belum'   => ['–', 'bg-gray-50 text-gray-400', 'Belum jatuh tempo'],
        'luar'    => ['·', 'text-gray-300', 'Di luar masa kepesertaan'],
    ];
    [$txt, $cls, $title] = $map[$status] ?? ['?', '', $status];
@endphp
<span title="{{ $title }}" aria-label="{{ $title }}"
    class="inline-flex items-center justify-center w-7 h-7 rounded text-xs font-semibold {{ $cls }}">{{ $txt }}</span>
