@props([
    'type' => 'button',
    'variante' => 'primaire', // primaire | secondaire | danger
    'taille' => 'normale',   // normale | petite
])

@php
    $styles = [
        'primaire' => 'bg-foret text-creme hover:bg-foret-fonce',
        'secondaire' => 'bg-transparent text-foret border border-foret hover:bg-foret-doux',
        'danger' => 'bg-terre text-creme hover:opacity-90',
    ];
    $tailles = [
        'normale' => 'px-5 py-2.5 text-sm',
        'petite' => 'px-3 py-1.5 text-xs',
    ];
@endphp

<button type="{{ $type }}"
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed '.$styles[$variante].' '.$tailles[$taille]]) }}>
    {{ $slot }}
</button>
