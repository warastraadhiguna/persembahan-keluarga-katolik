{{--
    Menu induk yang bisa dibuka-tutup. Pilihan buka/tutup diingat di browser (localStorage);
    bila salah satu halamannya sedang dibuka, menu selalu terbuka.
--}}
@props(['key', 'title', 'subtitle' => null, 'active' => false, 'badge' => 0])

<div x-data="{ open: {{ $active ? 'true' : "JSON.parse(localStorage.getItem('nav-{$key}') ?? 'false')" }} }"
    x-init="$watch('open', v => localStorage.setItem('nav-{{ $key }}', JSON.stringify(v)))">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()"
        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
            {{ $active ? 'bg-white/15 text-white' : 'text-primary-100 hover:bg-white/10 hover:text-white' }}">
        <span class="shrink-0">{{ $icon }}</span>
        <span class="flex-1 text-left leading-tight">
            {{ $title }}
            @if ($subtitle)
                <span class="block text-[11px] font-normal text-primary-200">{{ $subtitle }}</span>
            @endif
        </span>
        @if ($badge > 0)
            <span x-show="!open" class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-orange-500 text-white text-xs font-bold">{{ $badge > 9 ? '9+' : $badge }}</span>
        @endif
        <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" x-cloak
        x-transition:enter="transition-all duration-200 ease-out" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
        class="mt-1 mb-2 ml-5 pl-3 border-l border-white/20 space-y-0.5">
        {{ $slot }}
    </div>
</div>
