@extends('layouts.app')

@section('titre', 'Commandes — Administration Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminCommandes()">
    <h1 class="text-2xl font-bold mb-2">Commandes</h1>
    <p class="text-sm text-gris mb-6">Consultation en lecture seule.</p>

    <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-3" @submit.prevent="charger(1)">
        <input type="search" x-model="filtres.reference" placeholder="Référence…" aria-label="Référence"
               class="rounded-lg border border-gris/40 px-3 py-2 text-sm">
        <select x-model="filtres.statut" aria-label="Statut" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
            <option value="">Tous les statuts</option>
            <template x-for="s in statuts" :key="s"><option :value="s" x-text="labelStatut(s)"></option></template>
        </select>
        <select x-model="filtres.region" aria-label="Région" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
            <option value="">Toutes les régions</option>
            <template x-for="r in regions" :key="r"><option :value="r" x-text="r"></option></template>
        </select>
        <x-bouton type="submit">Filtrer</x-bouton>
    </form>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 6" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-16 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && items.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucune commande ne correspond.
    </div>

    {{-- Cartes (mobile + desktop unifié) --}}
    <ul x-show="!chargement && items.length > 0" class="space-y-3">
        <template x-for="c in items" :key="c.id">
            <li>
                <a :href="'/admin/commandes/' + c.id" class="block bg-white rounded-xl border border-encre/10 p-4 hover:border-foret transition-colors">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold" x-text="c.reference"></p>
                            <p class="text-sm text-gris mt-0.5" x-text="c.annonce ? c.annonce.titre : ''"></p>
                            <p class="text-xs text-brume mt-1" x-text="'Acheteur : ' + (c.acheteur ? c.acheteur.nom : '—') + ' · Producteur : ' + (c.annonce && c.annonce.producteur ? c.annonce.producteur.nom : '—')"></p>
                        </div>
                        <div class="text-right shrink-0">
                            <span :class="badgeClass(c.statut)" class="px-2 py-0.5 rounded-full text-xs font-medium border" x-text="labelStatut(c.statut)"></span>
                            <p class="text-xs text-gris mt-1" x-text="c.quantite + ' ' + (c.annonce ? c.annonce.unite : '')"></p>
                        </div>
                    </div>
                </a>
            </li>
        </template>
    </ul>

    <nav x-show="!chargement && pages > 1" class="flex items-center justify-center gap-1 mt-8" aria-label="Pagination">
        <template x-for="p in pagesListe" :key="p">
            <button @click="charger(p)" :class="p === page ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret bg-white'"
                    class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
        </template>
    </nav>
</section>
@endsection

@push('scripts')
<script>
function adminCommandes() {
    return {
        items: [], page: 1, pages: 1, chargement: true,
        statuts: ['en_attente', 'acceptee', 'terminee', 'refusee', 'annulee'],
        regions: ['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'],
        filtres: { reference: '', statut: '', region: '' },

        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        labelStatut(s) {
            return { en_attente: 'En attente', acceptee: 'Acceptée', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée' }[s] || s;
        },
        badgeClass(s) {
            return { en_attente: 'bg-paille text-terre border-terre', acceptee: 'bg-foret-doux text-foret-fonce border-foret', terminee: 'bg-foret-doux text-foret-fonce border-foret', refusee: 'bg-paille/60 text-terre border-terre/60', annulee: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },

        async charger(p = 1) {
            this.chargement = true;
            const params = new URLSearchParams({ page: p });
            if (this.filtres.reference) params.set('reference', this.filtres.reference);
            if (this.filtres.statut) params.set('statut', this.filtres.statut);
            if (this.filtres.region) params.set('region', this.filtres.region);
            const { ok, data } = await api('/api/admin/commandes?' + params);
            if (ok && data) {
                this.items = data.data || [];
                this.page = data.current_page || 1;
                this.pages = data.last_page || 1;
            }
            this.chargement = false;
        },

        init() {
            const url = new URL(location.href);
            this.filtres.statut = url.searchParams.get('statut') || '';
            this.charger();
        },
    };
}
</script>
@endpush
