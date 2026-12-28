@props(['title', 'open' => false])

<div x-data="{ expanded: @js($open) }" {{ $attributes->merge(['class' => 'flex flex-col gap-1 mt-3']) }}>
    <button type="button"
            @click="expanded = !expanded"
            :aria-expanded="expanded.toString()"
            class="flex items-center justify-between text-xs uppercase tracking-wider text-text-muted hover:text-text-main px-2 py-2 transition-colors">
        <span>{{ $title }}</span>
        <svg class="w-4 h-4 transition-transform" :class="expanded && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M6 9l6 6 6-6"></path>
        </svg>
    </button>

    <div x-show="expanded" class="flex flex-col gap-1" @unless($open) style="display: none;" @endunless>
        {{ $slot }}
    </div>
</div>
