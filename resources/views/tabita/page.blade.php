<x-main-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-800">{{ $title }}</h1>
    </x-slot>

    @livewire($livewireComponent)

    @if (! empty($qrScanner))
        @include('tabita.partials.qr-script')
    @endif
</x-main-layout>
