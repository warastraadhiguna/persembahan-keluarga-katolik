@php
    $cls = ['layak' => 'bg-green-100 text-green-800', 'tidak_layak' => 'bg-red-100 text-red-700', 'perlu_verifikasi' => 'bg-amber-100 text-amber-800'][$kelayakan] ?? 'bg-gray-100';
@endphp
<span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $cls }}">{{ \App\Models\Tabita\Claim::kelayakanLabel($kelayakan) }}</span>
