<x-main-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-gray-800">Anggota Keluarga</h1>
    </x-slot>

    <livewire:manage-family-members :family="$family" />
</x-main-layout>
