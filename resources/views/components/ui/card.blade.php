@props(['title' => null, 'description' => null, 'padding' => true])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title !== null || isset($actions))
        <div class="card-header">
            <div>
                @if ($title !== null)
                    <h3 class="text-base font-semibold text-ink-900">{{ $title }}</h3>
                @endif
                @if ($description !== null)
                    <p class="mt-0.5 text-sm text-ink-500">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding ? 'card-body' : '' }}">
        {{ $slot }}
    </div>
</div>
