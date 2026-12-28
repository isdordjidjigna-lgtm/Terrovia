@props(['type' => 'info']) {{-- info | succes | erreur --}}

@php
    $styles = [
        'info' => 'bg-foret-doux border-foret text-foret-fonce',
        'succes' => 'bg-foret-doux border-foret text-foret-fonce',
        'erreur' => 'bg-paille border-terre text-terre',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.$styles[$type]]) }} role="alert">
    {{ $slot }}
</div>
