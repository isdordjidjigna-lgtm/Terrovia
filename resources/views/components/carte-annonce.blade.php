@props(['annonce'])

<a href="{{ route('annonce', $annonce) }}"
   class="group block bg-white rounded-xl border border-encre/10 overflow-hidden hover:shadow-lg hover:border-foret/40 transition-all">
    <div class="aspect-[4/3] bg-foret-doux flex items-center justify-center overflow-hidden">
        @if($annonce->photo)
            <img src="{{ asset('storage/'.$annonce->photo) }}" alt="{{ $annonce->titre }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                 loading="lazy">
        @else
            <span class="text-4xl" aria-hidden="true">🌾</span>
        @endif
    </div>
    <div class="p-4">
        <div class="flex items-start justify-between gap-2">
            <h3 class="font-semibold text-encre leading-snug line-clamp-2">{{ $annonce->titre }}</h3>
            <x-badge :statut="$annonce->statut" />
        </div>
        <p class="mt-1 text-xs text-gris">
            {{ $annonce->categorie?->nom }} · {{ $annonce->localite }}, {{ $annonce->region }}
        </p>
        <div class="mt-3 flex items-end justify-between">
            <div>
                <p class="text-lg font-bold text-foret">{{ number_format($annonce->prix_unitaire, 0, ',', ' ') }} FCFA</p>
                <p class="text-xs text-gris">/ {{ $annonce->unite }}</p>
            </div>
            <p class="text-xs text-gris">{{ $annonce->quantite_disponible }} {{ $annonce->unite }}</p>
        </div>
        @if($annonce->relationLoaded('producteur') && $annonce->producteur)
            <p class="mt-2 text-xs text-brume">Par {{ $annonce->producteur->nom }}</p>
        @endif
    </div>
</a>
