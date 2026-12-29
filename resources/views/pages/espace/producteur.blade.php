@extends('layouts.app')

@section('titre', 'Mon espace — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="espaceProducteur()">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Bonjour {{ auth()->user()->nom }}</h1>
            <p class="text-gris text-sm mt-1">Votre espace producteur</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('annonce.nouvelle') }}" class="px-4 py-2 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce">Publier une récolte</a>
            <a href="{{ route('besoins-achat') }}" class="px-4 py-2 rounded-lg border border-encre/20 text-sm font-medium hover:border-foret hover:text-foret">Besoins des acheteurs</a>
        </div>
    </div>

    {{-- Statistiques (GET /api/producteur/statistiques) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Annonces actives</p>
            <p class="text-3xl font-bold text-foret mt-1" x-text="stats ? stats.annonces_actives : '…'"></p>
        </div>
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Commandes en attente</p>
            <p class="text-3xl font-bold text-foret mt-1" x-text="stats ? (stats.commandes_par_statut?.en_attente ?? 0) : '…'"></p>
            <a href="{{ route('demandes') }}" class="text-xs text-foret hover:underline">Traitement →</a>
        </div>
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Note moyenne</p>
            <p class="text-3xl font-bold text-terre mt-1" x-text="stats ? (stats.note_moyenne ? stats.note_moyenne + ' ★' : '—') : '…'"></p>
        </div>
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Délai moyen de réponse</p>
            <p class="text-3xl font-bold text-foret mt-1" x-text="stats ? (stats.delai_moyen_reponse_heures !== null ? stats.delai_moyen_reponse_heures + ' h' : '—') : '…'"></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div>
            <h2 class="font-bold text-lg mb-4">Demandes en attente</h2>
            <div x-show="chargement" class="space-y-3">
                <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-20 animate-pulse"></div></template>
            </div>
            <div x-show="!chargement && demandes.length === 0" class="bg-white rounded-xl border border-encre/10 p-6 text-center text-gris text-sm">
                Aucune demande en attente.
            </div>
            <ul x-show="!chargement && demandes.length > 0" class="space-y-3">
                <template x-for="c in demandes" :key="c.id">
                    <li>
                        <a :href="'/commandes/' + c.id" class="block bg-white rounded-xl border border-encre/10 p-4 hover:border-foret/50 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-medium truncate" x-text="c.reference"></p>
                                    <p class="text-xs text-gris" x-text="(c.acheteur ? c.acheteur.nom : '') + ' · ' + (c.annonce ? c.annonce.titre : '')"></p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium border bg-paille text-terre border-terre whitespace-nowrap">En attente</span>
                            </div>
                        </a>
                    </li>
                </template>
            </ul>
            <a href="{{ route('demandes') }}" class="inline-block mt-4 text-sm text-foret hover:underline">Toutes les demandes →</a>
        </div>

        <div>
            <h2 class="font-bold text-lg mb-4">Mes annonces récentes</h2>
            <div x-show="chargement" class="space-y-3">
                <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-20 animate-pulse"></div></template>
            </div>
            <div x-show="!chargement && annonces.length === 0" class="bg-white rounded-xl border border-encre/10 p-6 text-center text-gris text-sm">
                Aucune annonce. <a href="{{ route('annonce.nouvelle') }}" class="text-foret hover:underline">Publier une récolte →</a>
            </div>
            <ul x-show="!chargement && annonces.length > 0" class="space-y-3">
                <template x-for="a in annonces" :key="a.id">
                    <li class="bg-white rounded-xl border border-encre/10 p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium truncate" x-text="a.titre"></p>
                            <p class="text-xs text-gris" x-text="a.quantite_disponible + ' ' + a.unite + ' · ' + a.prix_unitaire + ' FCFA/' + a.unite"></p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span :class="badgeClass(a.statut)" class="px-2.5 py-0.5 rounded-full text-xs font-medium border" x-text="a.statut"></span>
                            <a :href="'/mes-annonces/' + a.id + '/modifier'" class="text-xs text-foret hover:underline">Modifier</a>
                        </div>
                    </li>
                </template>
            </ul>
            <a href="{{ route('mes-annonces') }}" class="inline-block mt-4 text-sm text-foret hover:underline">Gérer mes annonces →</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function espaceProducteur() {
    return {
        stats: null, demandes: [], annonces: [], chargement: true,
        badgeClass(s) {
            return { active: 'bg-foret-doux text-foret-fonce border-foret', epuisee: 'bg-sable/60 text-terre border-terre/40', retiree: 'bg-paille/60 text-terre border-terre/60', masquee: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        async init() {
            const [st, cmd, ann] = await Promise.all([
                api('/api/producteur/statistiques'),
                api('/api/producteur/commandes?statut=en_attente&per_page=5'),
                api('/api/mes-annonces?per_page=5'),
            ]);
            if (st.ok) this.stats = st.data;
            if (cmd.ok) this.demandes = cmd.data?.data || [];
            if (ann.ok) this.annonces = ann.data?.data || [];
            this.chargement = false;
        },
    };
}
</script>
@endpush
