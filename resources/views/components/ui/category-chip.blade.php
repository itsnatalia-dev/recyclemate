@props(['category'])

<span
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium']) }}
    style="background-color: {{ $category->color }}1a; color: {{ $category->color }};"
>
    <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $category->color }};"></span>
    {{ $category->name }}
</span>
