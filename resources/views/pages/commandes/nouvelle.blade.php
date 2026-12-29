@extends('layouts.app')

@section('titre', 'Demande de commande — Terrovia')

@section('contenu')
<section class="max-w-2xl mx-auto px-4 py-10" x-data="commandeNouvelle({{ $annonce->id }}, {{ (float) $annonce->quantite_disponible }}, {{ (float) $annonce->quantite_min }}, {{ (float) $annonce->prix_unitaire }}, '{{ addslashes($annonce->unite) }}', '{{ addslashes($annonce->titre) }}')">
    <h1 class="text-2xl font-bold mb-2">Demander une commande</h1>
    <p class="text-gris text-sm mb-6">Annonce : <span class="font-medium text-encre">{{ $annonce->titre }}</span></p>

    <div class="bg-white rounded-xl border border-encre/10 p-6 space-y-5">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><span class="text-gris">Prix unitaire</span><p class="font-bold text-foret text-lg">{{ number_format($annonce->prix_unitaire, 0, ',', ' ') }} FCFA / {{ $annonce->unite }}</p></div>
            <div><span class="text-gris">Stock disponible</span><p class="font-semibold">{{ $annonce->quantite_disponible }} {{ $annonce->unite }}</p></div>
        </div>

        <form @submit.prevent="envoyer()" class="space-y-4" novalidate>
            <div>
                <label for="quantite" class="block text-sm font-medium mb-1">
                    Quantité ({{ $annonce->unite }}) <span class="text-terre">*</span>
                </label>
                <input type="number" id="quantite" name="quantite" x-model.number="quantite"
                       min="{{ $annonce->quantite_min }}" max="{{ $annonce->quantite_disponible }}" step="any" required
                       :aria-invalid="!!erreurQuantite" :aria-describedby="erreurQuantite ? 'erreur-quantite' : 'aide-quantite'"
                       class="w-full rounded-lg border px-4 py-2.5 text-sm focus:outline-none focus:ring-2"
                       :class="erreurQuantite ? 'border-terre focus:ring-terre/40' : 'border-gris/40 focus:ring-foret/40'">
                <p id="aide-quantite" class="mt-1 text-xs text-gris">Minimum : {{ $annonce->quantite_min }} {{ $annonce->unite }} — Maximum : {{ $annonce->quantite_disponible }} {{ $annonce->unite }}</p>
                <p id="erreur-quantite" x-show="erreurQuantite" x-text="erreurQuantite" class="mt-1 text-xs text-terre font-medium" x-cloak></p>
            </div>

            <div>
                <label for="montant" class="block text-sm font-medium mb-1">Montant indicatif</label>
                <p class="text-lg font-bold text-foret" x-text="montant() + ' FCFA'"></p>
                <p class="text-xs text-gris">Le prix convenu sera confirmé par le producteur.</p>
            </div>

            <x-alerte x-show="erreur" x-text="erreur" type="erreur" x-cloak ></x-alerte>
            <x-alerte x-show="succes" type="succes" x-cloak >
                Demande envoyée ! Le producteur va étudier votre commande.
                <a href="{{ route('mes-commandes') }}" class="underline font-medium">Suivre mes commandes →</a>
            </x-alerte>

            <div x-show="!succes" class="flex gap-3">
                <x-bouton type="submit" x-bind:disabled="envoi" class="flex-1">
                    <span x-show="!envoi">Envoyer la demande</span>
                    <span x-show="envoi">Envoi…</span>
                </x-bouton>
                <a href="{{ route('annonce', $annonce) }}" class="px-5 py-2.5 rounded-lg border border-encre/20 text-sm font-medium hover:border-foret">Annuler</a>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
function commandeNouvelle(annonceId, stock, quantiteMin, prix, unite, titre) {
    return {
        annonceId, stock, quantiteMin, prix, unite, titre,
        quantite: quantiteMin || 1, erreurQuantite: '', erreur: '', succes: false, envoi: false,

        montant() {
            const q = parseFloat(this.quantite) || 0;
            return Math.round(q * this.prix).toLocaleString('fr-FR');
        },

        async envoyer() {
            this.erreur = ''; this.erreurQuantite = ''; this.envoi = true;
            const q = parseFloat(this.quantite);
            if (!q || q <= 0) { this.erreurQuantite = 'La quantité doit être supérieure à 0.'; this.envoi = false; return; }
            if (q < this.quantiteMin) { this.erreurQuantite = 'Quantité inférieure au minimum (' + this.quantiteMin + ' ' + this.unite + ').'; this.envoi = false; return; }
            if (q > this.stock) { this.erreurQuantite = 'Stock insuffisant : ' + this.stock + ' ' + this.unite + ' disponibles.'; this.envoi = false; return; }

            const { ok, status, data } = await api('/api/commandes', {
                method: 'POST',
                body: { annonce_id: this.annonceId, quantite: q },
            });
            if (ok) {
                this.succes = true;
            } else {
                // Message 422 lisible de l'API.
                this.erreur = data?.message || 'La demande n’a pas pu être envoyée.';
                if (data?.quantite_disponible !== undefined) this.erreurQuantite = 'Stock disponible : ' + data.quantite_disponible + ' ' + this.unite + '.';
                if (data?.quantite_min !== undefined) this.erreurQuantite = 'Minimum : ' + data.quantite_min + ' ' + this.unite + '.';
                if (data?.errors) {
                    const premier = Object.values(data.errors).flat()[0];
                    if (premier) this.erreurQuantite = premier;
                }
            }
            this.envoi = false;
        },
    };
}
</script>
@endpush
