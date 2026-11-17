@props(['type' => 'info'])

@php
    $styles = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'danger' => 'border-rose-200 bg-rose-50 text-rose-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        default => 'border-sky-200 bg-sky-50 text-sky-800',
    };
@endphp

<div role="alert" {{ $attributes->merge(['class' => "flex gap-3 rounded-xl border px-4 py-3 text-sm {$styles}"]) }}>
    <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        @switch($type)
            @case('success')
                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                @break
            @case('danger')
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 3h.01M10.3 3.9 2.6 17.1A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.9L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                @break
            @case('warning')
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M12 3l9 18H3L12 3Z" />
                @break
            @default
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-9v4m0-8h.01" />
        @endswitch
    </svg>
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
