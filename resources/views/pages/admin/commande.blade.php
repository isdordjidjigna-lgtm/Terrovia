@extends('layouts.app')

@section('titre', 'Commande — Administration Terrovia')

@section('contenu')
<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminCommandeShow({{ $commandeId }})">
    <a href="{{ route('admin.commandes') }}" class="text-sm text-foret hover:underline">← Toutes les commandes</a>

    <div x-show="chargement" class="mt-6 space-y-4">
        <div class="bg-white rounded-xl border border-encre/10 h-40 animate-pulse"></div>
        <div class="bg-white rounded-xl border border-encre/10 h-32 animate-pulse"></div>
    </div>

    <div x-show="!chargement && erreur" class="mt-6 bg-white rounded-xl border border-encre/10 p-10 text-center">
        <p class="font-semibold text-terre" x-text="erreur"></p>
    </div>

    <template x-if="!chargement && commande">
        <div class="mt-6 space-y-6">
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gris">Commande</p>
                        <h1 class="text-2xl font-bold" x-text="commande.reference"></h1>
                        <p class="text-sm text-gris mt-1" x-text="commande.annonce ? commande.annonce.titre : ''"></p>
                    </div>
                    <span :class="badgeClass(commande.statut)" class="px-3 py-1 rounded-full text-sm font-medium border" x-text="badgeLabel(commande.statut)"></span>
                </div>

                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 text-sm">
                    <div><dt class="text-gris">Quantité</dt><dd class="font-semibold" x-text="commande.quantite + ' ' + (commande.annonce ? commande.annonce.unite : '')"></dd></div>
                    <div><dt class="text-gris">Prix convenu</dt><dd class="font-semibold" x-text="commande.prix_convenu ? commande.prix_convenu.toLocaleString('fr-FR') + ' FCFA' : '—'"></dd></div>
                    <div><dt class="text-gris">Montant indicatif</dt><dd class="font-semibold text-foret" x-text="(commande.montant_indicatif ?? 0).toLocaleString('fr-FR') + ' FCFA'"></dd></div>
                    <div><dt class="text-gris">Créée le</dt><dd class="font-semibold" x-text="new Date(commande.created_at).toLocaleDateString('fr-FR')"></dd></div>
                    <div x-show="commande.motif"><dt class="text-gris">Motif</dt><dd class="font-semibold" x-text="commande.motif"></dd></div>
                </dl>
            </div>

            {{-- Coordonnées : uniquement si l'API les renvoie (acceptee/terminee) --}}
            <div x-show="commande.coordonnees_visibles" class="bg-foret-doux/50 rounded-xl border border-foret/30 p-6">
                <h2 class="font-bold mb-3">Coordonnées</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div x-show="commande.acheteur">
                        <p class="font-semibold" x-text="'Acheteur : ' + commande.acheteur.nom"></p>
                        <p class="text-gris" x-text="[commande.acheteur.ville, commande.acheteur.region].filter(Boolean).join(', ')"></p>
                        <p class="text-gris" x-show="commande.acheteur.telephone" x-text="commande.acheteur.telephone"></p>
                        <p class="text-gris" x-show="commande.acheteur.email" x-text="commande.acheteur.email"></p>
                    </div>
                    <div x-show="commande.producteur">
                        <p class="font-semibold" x-text="'Producteur : ' + commande.producteur.nom"></p>
                        <p class="text-gris" x-text="[commande.producteur.ville, commande.producteur.region].filter(Boolean).join(', ')"></p>
                        <p class="text-gris" x-show="commande.producteur.telephone" x-text="commande.producteur.telephone"></p>
                        <p class="text-gris" x-show="commande.producteur.email" x-text="commande.producteur.email"></p>
                    </div>
                </div>
            </div>
            <div x-show="!commande.coordonnees_visibles" class="bg-white rounded-xl border border-encre/10 p-4 text-sm text-gris">
                🔒 Coordonnées masquées tant que la commande n'est ni acceptée ni terminée.
            </div>

            {{-- Historique --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <h2 class="font-bold mb-4">Historique</h2>
                <ul class="space-y-3">
                    <template x-for="h in historique" :key="h.id">
                        <li class="flex items-start gap-3 text-sm">
                            <span class="mt-1 w-2 h-2 rounded-full bg-foret shrink-0"></span>
                            <div>
                                <p><span class="font-medium" x-text="labelStatut(h.ancien_statut) + ' → ' + labelStatut(h.nouveau_statut)"></span></p>
                                <p class="text-xs text-gris" x-text="(h.motif || '') + ' · ' + new Date(h.created_at).toLocaleString('fr-FR')"></p>
                            </div>
                        </li>
                    </template>
                    <li x-show="historique.length === 0" class="text-sm text-gris">Aucun événement.</li>
                </ul>
            </div>
        </div>
    </template>
</section>
@endsection

@push('scripts')
<script>
function adminCommandeShow(id) {
    return {
        commande: null, historique: [], chargement: true, erreur: '',
        badgeClass(s) {
            return { en_attente: 'bg-paille text-terre border-terre', acceptee: 'bg-foret-doux text-foret-fonce border-foret', terminee: 'bg-foret-doux text-foret-fonce border-foret', refusee: 'bg-paille/60 text-terre border-terre/60', annulee: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        badgeLabel(s) {
            return { en_attente: 'En attente', acceptee: 'Acceptée', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée' }[s] || s;
        },
        labelStatut(s) { return s === 'aucune' || !s ? 'Création' : this.badgeLabel(s); },
        async init() {
            const { ok, data } = await api('/api/commandes/' + id);
            if (ok && data) {
                this.commande = data.commande;
                this.historique = data.historique || [];
            } else {
                this.erreur = data?.message || 'Commande introuvable.';
            }
            this.chargement = false;
        },
    };
}
</script>
@endpush
