@extends('layouts.app')

@section('titre', 'Catalogue — Terrovia')

@section('contenu')
<section class="bg-encre text-creme">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-bold">Catalogue</h1>
        <p class="text-creme/70 mt-2">Produits agricoles disponibles à la vente au Togo.</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="catalogue()">
    {{-- Filtres --}}
    <form class="bg-white rounded-xl border border-encre/10 p-4 md:p-6 mb-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4" @submit.prevent="charger(1)">
        <div class="lg:col-span-2">
            <label class="block text-sm font-medium mb-1" for="q">Recherche</label>
            <input type="search" id="q" x-model="filtres.q" placeholder="Produit, description…"
                   class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40 focus:border-foret">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1" for="categorie_id">Catégorie</label>
            <select id="categorie_id" x-model="filtres.categorie_id" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                <option value="">Toutes</option>
                @foreach($categories as $categorie)
                    <option value="{{ $categorie->id }}">{{ $categorie->nom }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1" for="region">Région</label>
            <select id="region" x-model="filtres.region" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                <option value="">Toutes</option>
                @foreach(['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'] as $region)
                    <option value="{{ $region }}">{{ $region }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1" for="prix_max">Prix max (FCFA)</label>
            <input type="number" id="prix_max" x-model="filtres.prix_max" min="0" placeholder="Ex : 5000"
                   class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40">
        </div>
        <div class="flex items-end gap-2">
            <label class="flex items-center gap-2 text-sm pb-2.5">
                <input type="checkbox" x-model="filtres.disponible" class="rounded border-gris/40 text-foret focus:ring-foret/40">
                Disponibles uniquement
            </label>
        </div>
        <div class="sm:col-span-2 lg:col-span-6 flex flex-wrap items-center gap-3">
            <label class="text-sm font-medium" for="tri">Trier par</label>
            <select id="tri" x-model="filtres.tri" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
                <option value="date_desc">Plus récentes</option>
                <option value="prix_asc">Prix croissant</option>
                <option value="prix_desc">Prix décroissant</option>
            </select>
            <button type="submit" class="px-5 py-2 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce transition-colors">
                Rechercher
            </button>
            <button type="button" @click="reinitialiser()" class="text-sm text-gris hover:text-terre">Réinitialiser</button>
        </div>
    </form>

    {{-- Résultats --}}
    <p class="text-sm text-gris mb-4" x-show="!chargement" x-text="total + ' annonce' + (total > 1 ? 's' : '')"></p>

    <div x-show="chargement" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" aria-busy="true">
        <template x-for="i in 6" :key="i">
            <div class="bg-white rounded-xl border border-encre/10 h-64 animate-pulse"></div>
        </template>
    </div>

    <div x-show="!chargement && annonces.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center">
        <p class="text-4xl mb-3">🔍</p>
        <p class="font-semibold">Aucun résultat</p>
        <p class="text-gris text-sm mt-1">Essayez d'élargir vos critères de recherche.</p>
    </div>

    <div x-show="!chargement && annonces.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="a in annonces" :key="a.id">
            <a :href="'/annonces/' + a.id" class="group block bg-white rounded-xl border border-encre/10 overflow-hidden hover:shadow-lg hover:border-foret/40 transition-all">
                <div class="aspect-[4/3] bg-foret-doux flex items-center justify-center overflow-hidden">
                    <template x-if="a.photo">
                        <img :src="'/storage/' + a.photo" :alt="a.titre" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                    </template>
                    <template x-if="!a.photo">
                        <span class="text-4xl" aria-hidden="true">🌾</span>
                    </template>
                </div>
                <div class="p-4">
                    <h3 class="font-semibold leading-snug line-clamp-2" x-text="a.titre"></h3>
                    <p class="mt-1 text-xs text-gris" x-text="(a.categorie ? a.categorie.nom + ' · ' : '') + a.localite + ', ' + a.region"></p>
                    <div class="mt-3 flex items-end justify-between">
                        <div>
                            <p class="text-lg font-bold text-foret" x-text="a.prix_unitaire.toLocaleString('fr-FR') + ' FCFA'"></p>
                            <p class="text-xs text-gris" x-text="'/ ' + a.unite"></p>
                        </div>
                        <p class="text-xs text-gris" x-text="a.quantite_disponible + ' ' + a.unite"></p>
                    </div>
                    <p class="mt-2 text-xs text-brume" x-text="a.producteur ? 'Par ' + a.producteur.nom : ''"></p>
                </div>
            </a>
        </template>
    </div>

    {{-- Pagination --}}
    <nav x-show="!chargement && pages > 1" class="flex items-center justify-center gap-1 mt-10" aria-label="Pagination">
        <template x-for="p in pagesListe" :key="p">
            <button @click="charger(p)"
                    :class="p === page ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret hover:text-foret'"
                    class="px-3 py-1.5 rounded-lg text-sm transition-colors" x-text="p"></button>
        </template>
    </nav>
</section>
@endsection

@push('scripts')
<script>
function catalogue() {
    return {
        filtres: {
            q: new URLSearchParams(location.search).get('q') || '',
            categorie_id: new URLSearchParams(location.search).get('categorie_id') || '',
            region: new URLSearchParams(location.search).get('region') || '',
            prix_max: new URLSearchParams(location.search).get('prix_max') || '',
            disponible: new URLSearchParams(location.search).get('disponible') !== '0',
            tri: new URLSearchParams(location.search).get('tri') || 'date_desc',
        },
        annonces: [], page: 1, pages: 1, total: 0, chargement: true,

        get pagesListe() {
            return Array.from({ length: this.pages }, (_, i) => i + 1);
        },

        async charger(page = 1) {
            this.chargement = true;
            const params = new URLSearchParams();
            for (const [k, v] of Object.entries(this.filtres)) {
                if (k === 'disponible') {
                    params.set(k, v ? '1' : '0');
                } else if (v !== '' && v !== null && v !== undefined) {
                    params.set(k, v);
                }
            }
            params.set('page', page);
            const { ok, data } = await api('/api/annonces?' + params.toString());
            if (ok && data) {
                this.annonces = data.data || [];
                this.page = data.current_page || 1;
                this.pages = data.last_page || 1;
                this.total = data.total || 0;
            }
            this.chargement = false;
        },

        reinitialiser() {
            this.filtres = { q: '', categorie_id: '', region: '', prix_max: '', disponible: true, tri: 'date_desc' };
            this.charger(1);
        },

        init() { this.charger(); },
    };
}
</script>
@endpush
