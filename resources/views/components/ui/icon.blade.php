@props(['name' => 'dot'])

<svg {{ $attributes->merge(['class' => 'h-5 w-5', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.8', 'aria-hidden' => 'true', 'viewBox' => '0 0 24 24']) }}>
    @switch($name)
        @case('dashboard')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5 9.5V21h14V9.5" />
            @break
        @case('recycle')
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 19h10a2 2 0 0 0 1.7-3l-2.4-4M9 5.5 6.6 9.6a2 2 0 0 0 0 2l1 1.7M12 4l2 3.4M8.5 14.5 7 19m9-9 2 3.4M9.5 19H17" />
            @break
        @case('trash')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V4h6v3m-8 0 1 13h8l1-13" />
            @break
        @case('plus')
            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
            @break
        @case('history')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4l3 2" />
            @break
        @case('gift')
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 12v9H4v-9M2 7h20v5H2zM12 7v14M12 7c-2 0-4-1-4-2.5S9.5 2 12 7Zm0 0c2 0 4-1 4-2.5S14.5 2 12 7Z" />
            @break
        @case('bell')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-2.1A2 2 0 0 1 18 13.8V11a6 6 0 1 0-12 0v2.8c0 .4-.1.8-.3 1.1L4 17h5m6 0a3 3 0 1 1-6 0" />
            @break
        @case('book')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a2 2 0 0 1 2-2h14v18H6a2 2 0 0 1-2-2V5Zm0 12h16" />
            @break
        @case('store')
            <path stroke-linecap="round" stroke-linejoin="round" d="m3 9 2-5h14l2 5M3 9h18v11H3zM9 20v-6h6v6" />
            @break
        @case('check')
            <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
            @break
        @case('chart')
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2" />
            @break
        @case('users')
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9.5 10.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM21 19v-1a4 4 0 0 0-3-3.9M16.5 3.6a3.5 3.5 0 0 1 0 6.8" />
            @break
        @case('tag')
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13 13 20 3 10V3h7l10 10ZM7.5 7.5h.01" />
            @break
        @case('activity')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l3 8 4-16 3 8h4" />
            @break
        @case('user')
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 8.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0ZM4 20v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1" />
            @break
        @case('truck')
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16V6h11v10m0-6h4l3 3v3h-3m-11 0a2 2 0 1 0 4 0m4 0a2 2 0 1 0 4 0" />
            @break
        @case('scale')
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M3 8h18M6 8l-3 7a3 3 0 0 0 6 0L6 8Zm12 0-3 7a3 3 0 0 0 6 0l-3-7Z" />
            @break
        @default
            <circle cx="12" cy="12" r="3" />
    @endswitch
</svg>
