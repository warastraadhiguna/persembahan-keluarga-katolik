{{-- Pemakaian: @include('livewire.tabita.partials.modal', ['show' => 'showX', 'title' => '...', 'body' => 'view.name', 'wide' => true]) --}}
<div x-data x-show="$wire.{{ $show }}" x-cloak class="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto bg-black/40 p-4 sm:p-8">
    <div @click.outside="$wire.set('{{ $show }}', false)" class="w-full {{ ($wide ?? false) ? 'max-w-3xl' : 'max-w-lg' }} bg-white rounded-xl shadow-xl">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h3 class="text-base font-semibold text-gray-800">{{ $title }}</h3>
            <button type="button" wire:click="$set('{{ $show }}', false)" class="p-1 text-gray-400 hover:text-gray-600" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-5">
            @include($body)
        </div>
    </div>
</div>
