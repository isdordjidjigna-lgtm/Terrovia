@extends('layouts.app')

@section('titre', 'Terrovia — Accueil')

@section('contenu')
{{-- Hero --}}
<section class="bg-encre text-creme">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
        <div class="max-w-2xl">
            <p class="text-paille font-medium text-sm uppercase tracking-widest mb-4">Marketplace agricole du Togo</p>
            <h1 class="text-3xl md:text-5xl font-bold leading-tight">
                Des produits frais, <span class="text-foret">du champ à votre table</span>
            </h1>
            <p class="mt-6 text-creme/80 text-lg leading-relaxed">
                Achetez directement auprès des producteurs togolais : fruits, légumes, céréales
                et produits transformés. Qualité garantie, prix justes, circuits courts.
            </p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <a href="{{ route('catalogue') }}"
                   class="inline-flex items-center justify-center px-6 py-3 rounded-lg bg-foret hover:bg-foret-fonce font-medium transition-colors">
                    Parcourir le catalogue
                </a>
                <a href="{{ route('inscription') }}"
                   class="inline-flex items-center justify-center px-6 py-3 rounded-lg border border-creme/30 hover:border-paille hover:text-paille transition-colors">
                    Vendre mes produits
                </a>
            </div>
        </div>
    </div>
</section>

{{-- Catégories --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <h2 class="text-2xl font-bold mb-6">Catégories</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        @foreach($categories as $categorie)
            <a href="{{ route('catalogue', ['categorie_id' => $categorie->id]) }}"
               class="bg-white rounded-xl border border-encre/10 p-4 text-center hover:border-foret hover:shadow-md transition-all">
                <span class="block text-2xl mb-2" aria-hidden="true">🌿</span>
                <span class="text-sm font-medium">{{ $categorie->nom }}</span>
            </a>
        @endforeach
    </div>
</section>

{{-- Dernières annonces --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold">Dernières annonces</h2>
        <a href="{{ route('catalogue') }}" class="text-foret font-medium text-sm hover:underline">Tout voir →</a>
    </div>
    @if($dernieresAnnonces->isEmpty())
        <x-alerte type="info">Aucune annonce disponible pour le moment. Revenez bientôt !</x-alerte>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($dernieresAnnonces as $annonce)
                <x-carte-annonce :annonce="$annonce" />
            @endforeach
        </div>
    @endif
</section>
@endsection
