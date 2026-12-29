@extends('layouts.app')

@section('titre', 'Mes commandes — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="mesCommandes()">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold">Mes commandes</h1>
        <select x-model="statut" @change="charger()" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white" aria-label="Filtrer par statut">
            <option value="">Tous les statuts</option>
            <option value="en_attente">En attente</option>
            <option value="acceptee">Acceptées</option>
            <option value="terminee">Terminées</option>
            <option value="refusee">Refusées</option>
            <option value="annulee">Annulées</option>
        </select>
    </div>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 4" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-24 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && commandes.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center">
        <p class="font-semibold">Aucune commande pour le moment</p>
        <p class="text-gris text-sm mt-1">Parcourez le <a href="{{ route('catalogue') }}" class="text-foret hover:underline">catalogue</a> pour passer votre première commande.</p>
    </div>

    {{-- Cartes (empilées sur mobile, tableau-like sur desktop) --}}
    <ul x-show="!chargement && commandes.length > 0" class="space-y-3">
        <template x-for="c in commandes" :key="c.id">
            <li>
                <a :href="'/commandes/' + c.id" class="block bg-white rounded-xl border border-encre/10 p-4 md:p-5 hover:border-foret/50 transition-colors">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold" x-text="c.reference"></p>
                            <p class="text-sm text-gris" x-text="c.annonce ? c.annonce.titre : ''"></p>
                            <p class="text-xs text-brume mt-1" x-text="new Date(c.created_at).toLocaleDateString('fr-FR')"></p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-foret" x-text="(c.montant_indicatif ?? 0).toLocaleString('fr-FR') + ' FCFA'"></p>
                            <p class="text-xs text-gris" x-text="c.quantite + ' ' + (c.annonce ? c.annonce.unite : '')"></p>
                        </div>
                        <span :class="badgeClass(c.statut)" class="px-3 py-1 rounded-full text-xs font-medium border" x-text="badgeLabel(c.statut)"></span>
                    </div>
                </a>
            </li>
        </template>
    </ul>

    <nav x-show="!chargement && pages > 1" class="flex items-center justify-center gap-1 mt-8" aria-label="Pagination">
        <template x-for="p in pagesListe" :key="p">
            <button @click="charger(p)" :class="p === page ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret'"
                    class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
        </template>
    </nav>
</section>
@endsection

@push('scripts')
<script>
function mesCommandes() {
    return {
        commandes: [], statut: '', page: 1, pages: 1, chargement: true,
        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        badgeClass(s) {
            return { en_attente: 'bg-paille text-terre border-terre', acceptee: 'bg-foret-doux text-foret-fonce border-foret', terminee: 'bg-foret-doux text-foret-fonce border-foret', refusee: 'bg-paille/60 text-terre border-terre/60', annulee: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        badgeLabel(s) {
            return { en_attente: 'En attente', acceptee: 'Acceptée', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée' }[s] || s;
        },
        async charger(p = 1) {
            this.chargement = true;
            const params = new URLSearchParams({ page: p });
            if (this.statut) params.set('statut', this.statut);
            const { ok, data } = await api('/api/acheteur/commandes?' + params);
            if (ok && data) {
                this.commandes = data.data || [];
                this.page = data.current_page || 1;
                this.pages = data.last_page || 1;
            }
            this.chargement = false;
        },
        init() { this.charger(); },
    };
}
</script>
@endpush
