@extends('layouts.app')

@section('titre', 'Gestion des stocks — Administration Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminStocks()">
    <h1 class="text-2xl font-bold mb-2">Gestion des stocks</h1>
    <p class="text-sm text-gris mb-6">Vue en lecture seule des quantités restantes. Le stock ne peut être modifié que par le producteur.</p>

    <div class="bg-white rounded-xl border border-encre/10 p-4 mb-6 flex flex-wrap gap-4 items-center">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" x-model="stockFaible" @change="charger(1)" class="rounded border-gris/40 text-foret focus:ring-foret/40">
            Stock faible uniquement
        </label>
        <p class="text-xs text-brume">Seuil : quantité restante ≤ max(minimum de commande, 10).</p>
    </div>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 6" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-16 animate-pulse"></div></template>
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
                            <span x-show="estFaible(a)" class="px-2 py-0.5 rounded-full text-xs font-medium border bg-paille text-terre border-terre">Stock faible</span>
                            <span :class="badgeClass(a.statut)" class="px-2 py-0.5 rounded-full text-xs font-medium border" x-text="labelStatut(a.statut)"></span>
                        </div>
                        <p class="text-sm text-gris mt-1" x-text="(a.categorie ? a.categorie.nom + ' · ' : '') + a.region"></p>
                        <p class="text-xs text-brume mt-1" x-text="'Par ' + (a.producteur ? a.producteur.nom : '')"></p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-lg font-bold" :class="estFaible(a) ? 'text-terre' : 'text-foret'" x-text="a.quantite_disponible + ' ' + a.unite"></p>
                        <p class="text-xs text-gris" x-text="'restant / min ' + a.quantite_min + ' ' + a.unite"></p>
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
</section>
@endsection

@push('scripts')
<script>
function adminStocks() {
    return {
        items: [], page: 1, pages: 1, chargement: true, stockFaible: false,

        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        labelStatut(s) { return { active: 'Active', epuisee: 'Épuisée', masquee: 'Masquée', retiree: 'Retirée' }[s] || s; },
        badgeClass(s) {
            return { active: 'bg-foret-doux text-foret-fonce border-foret', epuisee: 'bg-sable/60 text-terre border-terre/40', masquee: 'bg-paille text-terre border-terre', retiree: 'bg-encre/5 text-gris border-encre/20' }[s] || 'bg-creme text-gris border-gris/40';
        },
        // Seuil « stock faible » : <= max(quantite_min, 10) — pas de quantité initiale en base.
        estFaible(a) { return a.quantite_disponible <= Math.max(a.quantite_min, 10); },

        async charger(p = 1) {
            this.chargement = true;
            const params = new URLSearchParams({ page: p, per_page: 50 });
            const { ok, data } = await api('/api/admin/annonces?' + params);
            if (ok && data) {
                let liste = data.data || [];
                if (this.stockFaible) liste = liste.filter(a => this.estFaible(a));
                this.items = liste;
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
