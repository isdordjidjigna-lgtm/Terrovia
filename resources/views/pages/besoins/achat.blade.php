@extends('layouts.app')

@section('titre', 'Besoins des acheteurs — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="besoinsAchat()">
    <h1 class="text-2xl font-bold mb-2">Besoins des acheteurs</h1>
    <p class="text-gris text-sm mb-6">Besoins ouverts — faites une proposition pour décrocher la commande.</p>

    {{-- Filtres --}}
    <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-3" @submit.prevent="charger()">
        <input type="search" x-model="filtres.q" placeholder="Produit, description…" class="rounded-lg border border-gris/40 px-3 py-2 text-sm" aria-label="Recherche">
        <select x-model="filtres.region" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white" aria-label="Région">
            <option value="">Toutes les régions</option>
            <template x-for="r in regions" :key="r"><option :value="r" x-text="r"></option></template>
        </select>
        <input type="number" x-model.number="filtres.quantite_min" min="0" placeholder="Qté min." class="rounded-lg border border-gris/40 px-3 py-2 text-sm" aria-label="Quantité minimum">
        <button class="px-4 py-2 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce">Filtrer</button>
    </form>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 4" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-24 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && besoins.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucun besoin ouvert pour le moment.
    </div>

    <ul x-show="!chargement && besoins.length > 0" class="space-y-3">
        <template x-for="b in besoins" :key="b.id">
            <li>
                <a :href="'/besoins-achat/' + b.id" class="block bg-white rounded-xl border border-encre/10 p-4 md:p-5 hover:border-foret/50 transition-colors">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold" x-text="b.produit"></p>
                            <p class="text-sm text-gris mt-1" x-text="(b.categorie ? b.categorie.nom + ' · ' : '') + b.quantite + ' ' + b.unite + ' · ' + b.lieu_livraison"></p>
                            <p class="text-xs text-brume mt-1">
                                <span x-text="'Par ' + (b.acheteur ? b.acheteur.nom : '') + ' · limite ' + new Date(b.date_expiration).toLocaleDateString('fr-FR') + ' · ' + (b.propositions_count ?? 0) + ' proposition(s)'"></span>
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium border bg-paille text-terre border-terre shrink-0">Ouvert</span>
                    </div>
                </a>
            </li>
        </template>
    </ul>

    <nav x-show="!chargement && pages > 1" class="flex items-center justify-center gap-1 mt-8">
        <template x-for="p in pagesListe" :key="p">
            <button @click="charger(p)" :class="p === page ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret'"
                    class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
        </template>
    </nav>
</section>
@endsection

@push('scripts')
<script>
function besoinsAchat() {
    return {
        besoins: [], page: 1, pages: 1, chargement: true,
        regions: ['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'],
        filtres: { q: '', region: '', quantite_min: '' },
        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        async charger(p = 1) {
            this.chargement = true;
            const params = new URLSearchParams({ page: p });
            for (const [k, v] of Object.entries(this.filtres)) if (v !== '' && v !== null) params.set(k, v);
            const { ok, data } = await api('/api/besoins?' + params);
            if (ok && data) {
                this.besoins = data.data || [];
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
