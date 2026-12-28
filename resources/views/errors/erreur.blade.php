@extends('layouts.app')

@section('titre', $code.' — Terrovia')

@section('contenu')
<section class="max-w-xl mx-auto px-4 py-24 text-center">
    <p class="text-7xl font-bold text-foret">{{ $code }}</p>
    <h1 class="text-2xl font-bold mt-4">{{ $titre }}</h1>
    <p class="text-gris mt-3">{{ $message }}</p>
    <div class="mt-8 flex justify-center gap-3">
        <a href="{{ route('accueil') }}" class="px-5 py-2.5 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce transition-colors">Retour à l'accueil</a>
        <a href="{{ route('catalogue') }}" class="px-5 py-2.5 rounded-lg border border-encre/20 text-sm font-medium hover:border-foret hover:text-foret transition-colors">Voir le catalogue</a>
    </div>
</section>
@endsection
