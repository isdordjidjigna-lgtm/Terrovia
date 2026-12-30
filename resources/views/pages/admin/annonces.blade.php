@extends('layouts.app')

@section('titre', 'Annonces — Administration Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminAnnonces()">
    <h1 class="text-2xl font-bold mb-6">Annonces</h1>

    <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 grid grid-cols-1 sm:grid-cols-5 gap-3" @submit.prevent="charger(1)">
        <input type="search" x-model="filtres.q" placeholder="Titre, description…" aria-label="Recherche"
               class="rounded-lg border border-gris/40 px-3 py-2 text-sm sm:col-span-2">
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
        <template x-for="i in 6" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-20 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && items.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucune annonce ne correspond.
    </div>

    <ul x-show="!chargement && items.length > 0" class="space-y-3">
        <template x-for="a in items" :key="a.id">
            <li class="bg-white rounded-xl border border-encre/10 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <a :href="'/admin/annonces/' + a.id" class="font-semibold hover:text-foret hover:underline" x-text="a.titre"></a>
                            <span :class="badgeClass(a.statut)" class="px-2 py-0.5 rounded-full text-xs font-medium border" x-text="labelStatut(a.statut)"></span>
                        </div>
                        <p class="text-sm text-gris mt-1" x-text="(a.categorie ? a.categorie.nom + ' · ' : '') + a.quantite_disponible + ' ' + a.unite + ' · ' + a.prix_unitaire.toLocaleString('fr-FR') + ' FCFA · ' + a.region"></p>
                        <p class="text-xs text-brume mt-1" x-text="'Par ' + (a.producteur ? a.producteur.nom : '') + ' · ' + new Date(a.created_at).toLocaleDateString('fr-FR')"></p>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <template x-if="a.statut === 'active' || a.statut === 'epuisee'">
                            <button @click="demanderAction(a, 'masquer')" class="px-3 py-1.5 rounded-lg border border-terre/40 text-terre text-xs font-medium hover:bg-paille/40">Masquer</button>
                        </template>
                        <template x-if="a.statut === 'masquee'">
                            <button @click="demanderAction(a, 'afficher')" class="px-3 py-1.5 rounded-lg border border-foret/40 text-foret text-xs font-medium hover:bg-foret-doux">Afficher</button>
                        </template>
                        <template x-if="a.statut !== 'retiree'">
                            <button @click="demanderAction(a, 'supprimer')" class="px-3 py-1.5 rounded-lg border border-encre/20 text-gris text-xs font-medium hover:border-terre hover:text-terre">Retirer</button>
                        </template>
                    </div>
                </div>
            </li>
        </template>
    </ul>

    <nav x-show="!chargement && pages > 1" class="flex items-center justify-center gap-1 mt-8" aria-label="Pagination">
        <template x-for="p in pagesListe" :key="p">
            <button @click="charger(p)" :class="p === page ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret bg-white'"
                    class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
        </template>
    </nav>

    <x-alerte x-show="message" x-text="message" x-cloak class="mt-4"></x-alerte>
    <x-dialogue-motif />
</section>
@endsection

@push('scripts')
<script>
function adminAnnonces() {
    return {
        items: [], page: 1, pages: 1, chargement: true, message: '',
        dialogue: motifDialog(),
        statuts: ['active', 'epuisee', 'masquee', 'retiree'],
        regions: ['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'],
        filtres: { q: '', statut: '', region: '' },

        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        labelStatut(s) {
            return { active: 'Active', epuisee: 'Épuisée', masquee: 'Masquée', retiree: 'Retirée' }[s] || s;
        },
        badgeClass(s) {
            return { active: 'bg-foret-doux text-foret-fonce border-foret', epuisee: 'bg-sable/60 text-terre border-terre/40', masquee: 'bg-paille text-terre border-terre', retiree: 'bg-encre/5 text-gris border-encre/20' }[s] || 'bg-creme text-gris border-gris/40';
        },

        async charger(p = 1) {
            this.chargement = true;
            const params = new URLSearchParams({ page: p });
            if (this.filtres.q) params.set('q', this.filtres.q);
            if (this.filtres.statut) params.set('statut', this.filtres.statut);
            if (this.filtres.region) params.set('region', this.filtres.region);
            const { ok, data } = await api('/api/admin/annonces?' + params);
            if (ok && data) {
                this.items = data.data || [];
                this.page = data.current_page || 1;
                this.pages = data.last_page || 1;
            }
            this.chargement = false;
        },

        demanderAction(a, action) {
            const libelles = {
                masquer: ['Masquer l’annonce', `L'annonce « ${a.titre} » disparaîtra du catalogue public.`],
                afficher: ['Réafficher l’annonce', `L'annonce « ${a.titre} » redeviendra visible dans le catalogue.`],
                supprimer: ['Retirer l’annonce', `L'annonce « ${a.titre} » sera définitivement retirée (statut « retirée »).`],
            };
            const [titre, description] = libelles[action];
            const method = action === 'supprimer' ? 'DELETE' : 'PATCH';
            const url = action === 'supprimer' ? `/api/admin/annonces/${a.id}` : `/api/admin/annonces/${a.id}/${action}`;
            this.dialogue.ouvrir(titre, description, async (motif) => {
                const { ok, data } = await api(url, { method, body: { motif } });
                if (ok) {
                    if (action === 'masquer') a.statut = 'masquee';
                    if (action === 'afficher') a.statut = 'active';
                    if (action === 'supprimer') a.statut = 'retiree';
                    this.message = data?.message || 'Fait.';
                    return true;
                }
                return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
            });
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
