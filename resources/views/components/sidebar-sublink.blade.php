@props(['active' => false, 'navigate' => true, 'badge' => 0])

<a {{ $attributes->merge(['class' => 'flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm transition-colors '
        . ($active ? 'bg-white/20 text-white font-medium' : 'text-primary-100 hover:bg-white/10 hover:text-white')]) }}
    @if ($navigate) wire:navigate @endif
    @if ($active) aria-current="page" @endif>
    <span class="flex-1">{{ $slot }}</span>
    @if ($badge > 0)
        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-orange-500 text-white text-xs font-bold">{{ $badge > 9 ? '9+' : $badge }}</span>
    @endif
</a>
