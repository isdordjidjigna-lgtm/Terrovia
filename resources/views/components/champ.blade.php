@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
    'requis' => false,
    'aide' => null,
    'erreur' => null,
])

<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-encre mb-1">
        {{ $label }}@if($requis)<span class="text-terre"> *</span>@endif
    </label>
    <input type="{{ $type }}"
           id="{{ $name }}"
           name="{{ $name }}"
           value="{{ old($name, $value) }}"
           @if($requis) required @endif
           {{ $attributes->except(['class'])->merge(['class' => 'w-full rounded-lg border px-4 py-2.5 text-sm transition-colors focus:outline-none focus:ring-2 '.($erreur ? 'border-terre focus:ring-terre/40 bg-paille/20' : 'border-gris/40 focus:ring-foret/40 focus:border-foret bg-white')]) }}>
    @if($aide && !$erreur)
        <p class="mt-1 text-xs text-gris">{{ $aide }}</p>
    @endif
    @if($erreur)
        <p class="mt-1 text-xs text-terre font-medium">{{ $erreur }}</p>
    @endif
</div>
