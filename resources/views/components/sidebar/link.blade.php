@props(['href', 'active' => false, 'icon'])

<a href="{{ $href }}" class="sidebar-link {{ $active ? 'active' : '' }}" @click="close">
    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
        @switch($icon)
            @case('dashboard')
                <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                @break
            @case('workouts')
                <path d="M4 19L9 10L13 15L20 5"></path>
                <path d="M20 10V5H15"></path>
                @break
            @case('shoes')
                <path d="M2 17h17a3 3 0 0 0 3-3v-1l-6-2-3-5H8L6 9 2 10z"></path>
                <path d="M2 20h20"></path>
                @break
            @case('appointments')
                <rect x="3" y="4" width="18" height="17" rx="2"></rect>
                <path d="M16 2v4M8 2v4M3 10h18"></path>
                @break
            @case('races')
                <path d="M5 3v18"></path>
                <path d="M6 4h9l-1.5 3L18 10H6z"></path>
                @break
            @case('goals')
                <circle cx="12" cy="12" r="8"></circle>
                <circle cx="12" cy="12" r="4"></circle>
                <path d="M12 8v2"></path>
                <path d="M12 14v2"></path>
                @break
            @case('reports')
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <path d="M14 2v6h6"></path>
                <path d="M8 13h2"></path>
                <path d="M8 17h8"></path>
                <path d="M16 13l-4 4"></path>
                @break
            @case('studies')
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                @break
            @case('orders')
                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                <path d="M9 12h6M9 16h4"></path>
                @break
            @case('doctors')
                <circle cx="9" cy="8" r="3.5"></circle>
                <path d="M3 20a6 6 0 0 1 12 0"></path>
                <path d="M18 8v6M15 11h6"></path>
                @break
        @endswitch
    </svg>
    <span>{{ $slot }}</span>
</a>
