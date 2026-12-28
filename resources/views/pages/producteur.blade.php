@extends('layouts.app')

@section('titre', $producteur->nom.' — Producteur Terrovia')

@section('contenu')
<section class="bg-encre text-creme">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
            <span class="w-20 h-20 rounded-full bg-foret flex items-center justify-center text-creme text-3xl font-bold">
                {{ mb_substr($producteur->nom, 0, 1) }}
            </span>
            <div>
                <h1 class="text-3xl font-bold">{{ $producteur->nom }}</h1>
                <p class="text-creme/70 mt-1">{{ $producteur->ville }}, {{ $producteur->region }}</p>
                @if($producteur->profilProducteur?->description)
                    <p class="text-creme/80 mt-3 max-w-2xl">{{ $producteur->profilProducteur->description }}</p>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <h2 class="text-2xl font-bold mb-6">Avis clients</h2>

    @if($avis->isEmpty())
        <x-alerte type="info">Cet utilisateur n'a pas encore reçu d'avis.</x-alerte>
    @else
        <div class="space-y-4">
            @foreach($avis as $a)
                <article class="bg-white rounded-xl border border-encre/10 p-5">
                    <div class="flex items-center justify-between">
                        <p class="font-medium">{{ $a->auteur?->nom ?? 'Utilisateur' }}</p>
                        <p class="text-terre font-semibold">{{ str_repeat('★', $a->note) }}{{ str_repeat('☆', 5 - $a->note) }}</p>
                    </div>
                    @if($a->commentaire)
                        <p class="mt-2 text-encre/80 text-sm">{{ $a->commentaire }}</p>
                    @endif
                    <p class="mt-2 text-xs text-brume">{{ $a->created_at?->format('d/m/Y') }}</p>
                </article>
            @endforeach
        </div>
        <x-pagination :paginator="$avis" />
    @endif
</section>
@endsection
