@props(['label', 'value', 'hint' => null])

<div {{ $attributes->merge(['class' => 'card card-body']) }}>
    <p class="text-sm font-medium text-ink-500">{{ $label }}</p>
    <p class="mt-2 text-2xl font-bold tracking-tight text-ink-900">{{ $value }}</p>
    @if ($hint !== null)
        <p class="mt-1 text-xs text-ink-400">{{ $hint }}</p>
    @endif
</div>
