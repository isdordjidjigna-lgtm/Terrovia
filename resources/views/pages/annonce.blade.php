@extends('layouts.app')

@section('titre', $annonce->titre.' — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <nav class="text-sm text-gris mb-6">
        <a href="{{ route('accueil') }}" class="hover:text-foret">Accueil</a> /
        <a href="{{ route('catalogue') }}" class="hover:text-foret">Catalogue</a> /
        <span class="text-encre">{{ $annonce->titre }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {{-- Visuel --}}
        <div class="lg:col-span-2">
            <div class="aspect-[16/10] rounded-xl overflow-hidden bg-foret-doux flex items-center justify-center">
                @if($annonce->photo)
                    <img src="{{ asset('storage/'.$annonce->photo) }}" alt="{{ $annonce->titre }}" class="w-full h-full object-cover">
                @else
                    <span class="text-8xl" aria-hidden="true">🌾</span>
                @endif
            </div>
            <div class="mt-6 bg-white rounded-xl border border-encre/10 p-6">
                <h2 class="text-xl font-bold mb-3">Description</h2>
                <p class="text-encre/80 leading-relaxed whitespace-pre-line">{{ $annonce->description }}</p>
            </div>
        </div>

        {{-- Panneau d'achat --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <div class="flex items-start justify-between gap-2 mb-4">
                    <h1 class="text-2xl font-bold leading-tight">{{ $annonce->titre }}</h1>
                    <x-badge :statut="$annonce->statut" />
                </div>
                <p class="text-3xl font-bold text-foret">{{ number_format($annonce->prix_unitaire, 0, ',', ' ') }} FCFA
                    <span class="text-base font-normal text-gris">/ {{ $annonce->unite }}</span>
                </p>
                <dl class="mt-5 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-gris">Catégorie</dt><dd class="font-medium">{{ $annonce->categorie?->nom ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gris">Disponible</dt><dd class="font-medium">{{ $annonce->quantite_disponible }} {{ $annonce->unite }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gris">Quantité min.</dt><dd class="font-medium">{{ $annonce->quantite_min }} {{ $annonce->unite }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gris">Lieu</dt><dd class="font-medium">{{ $annonce->localite }}, {{ $annonce->region }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gris">Disponible le</dt><dd class="font-medium">{{ $annonce->date_disponibilite ? \Carbon\Carbon::parse($annonce->date_disponibilite)->format('d/m/Y') : '—' }}</dd></div>
                </dl>

                @auth
                    @if(auth()->user()->role === 'acheteur')
                        <a href="{{ route('commande.nouvelle', $annonce) }}" class="mt-5 block text-center px-5 py-3 rounded-lg bg-foret text-creme font-medium hover:bg-foret-fonce transition-colors">
                            Demander une commande
                        </a>
                    @elseif(auth()->user()->role === 'producteur')
                        <p class="mt-5 text-sm text-gris">Seuls les comptes acheteurs peuvent commander.</p>
                    @endif
                @else
                    <a href="{{ route('connexion') }}" class="mt-5 block text-center px-5 py-3 rounded-lg bg-foret text-creme font-medium hover:bg-foret-fonce transition-colors">
                        Demander une commande
                    </a>
                    <p class="mt-2 text-center text-xs text-gris">Connectez-vous ou créez un compte pour commander.</p>
                @endauth
            </div>

            {{-- Producteur public (RG12 : jamais de coordonnées privées) --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <h2 class="text-lg font-bold mb-3">Vendeur</h2>
                <a href="{{ route('producteur', $annonce->producteur) }}" class="flex items-center gap-3 group">
                    <span class="w-12 h-12 rounded-full bg-foret-doux flex items-center justify-center text-foret font-bold text-lg">
                        {{ mb_substr($annonce->producteur->nom, 0, 1) }}
                    </span>
                    <div>
                        <p class="font-semibold group-hover:text-foret transition-colors">{{ $annonce->producteur->nom }}</p>
                        <p class="text-sm text-gris">{{ $annonce->producteur->ville }}, {{ $annonce->producteur->region }}</p>
                        @if($nombreAvis > 0)
                            <p class="text-sm text-terre">★ {{ number_format($noteMoyenne, 1, ',', ' ') }} ({{ $nombreAvis }} avis)</p>
                        @else
                            <p class="text-sm text-brume">Pas encore d'avis</p>
                        @endif
                    </div>
                </a>

                {{-- Signaler (maquette 16) --}}
                @auth
                    @if(auth()->id() !== $annonce->producteur_id)
                        <div class="mt-4 border-t border-encre/10 pt-4" x-data="signalement({{ $annonce->id }}, 'annonce')">
                            <button @click="ouvert = !ouvert" class="text-xs text-gris hover:text-terre underline">Signaler cette annonce</button>
                            <div x-show="ouvert" x-cloak class="mt-3 space-y-2 bg-paille/20 rounded-lg p-3">
                                <label class="block text-xs font-medium" for="motif-signalement">Motif</label>
                                <input id="motif-signalement" x-model="motif" maxlength="80" placeholder="Ex : arnaque, produit non conforme…"
                                       class="w-full rounded border border-gris/40 px-3 py-1.5 text-xs">
                                <label class="block text-xs font-medium" for="desc-signalement">Description (facultatif)</label>
                                <textarea id="desc-signalement" x-model="description" rows="2" class="w-full rounded border border-gris/40 px-3 py-1.5 text-xs"></textarea>
                                <x-bouton taille="petite" @click="envoyer()" x-bind:disabled="enCours || !motif.trim()">Envoyer le signalement</x-bouton>
                                <p x-show="message" x-text="message" class="text-xs" :class="succes ? 'text-foret' : 'text-terre'"></p>
                            </div>
                        </div>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function signalement(cibleId, type) {
    return {
        ouvert: false, motif: '', description: '', enCours: false, message: '', succes: false,
        async envoyer() {
            this.enCours = true; this.message = ''; this.succes = false;
            const corps = type === 'annonce'
                ? { annonce_id: cibleId, motif: this.motif.trim(), description: this.description || null }
                : { compte_vise_id: cibleId, motif: this.motif.trim(), description: this.description || null };
            const { ok, data } = await api('/api/signalements', { method: 'POST', body: corps });
            if (ok) { this.succes = true; this.message = 'Signalement enregistré. Merci.'; this.ouvert = false; }
            else { this.message = data?.message || 'Envoi impossible.'; }
            this.enCours = false;
        },
    };
}
</script>
@endpush
