<div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-600">
    @foreach (['lunas' => 'Lunas', 'dimuka' => 'Lunas, dibayar di muka', 'tunggak' => 'Tunggakan', 'belum' => 'Belum jatuh tempo', 'luar' => 'Di luar masa kepesertaan'] as $s => $label)
        <span class="inline-flex items-center gap-1.5">@include('livewire.tabita.partials.status-cell', ['status' => $s]) {{ $label }}</span>
    @endforeach
</div>
