@extends('layouts.app')

@section('titre', 'Journal d\'actions — Administration Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminJournal()">
    <h1 class="text-2xl font-bold mb-2">Journal d'actions</h1>
    <p class="text-sm text-gris mb-6">Traçabilité des actions d'administration. Lecture seule.</p>

    <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 grid grid-cols-2 sm:grid-cols-5 gap-3" @submit.prevent="charger(1)">
        <div class="col-span-2 sm:col-span-1">
            <label for="filtre-action" class="block text-xs font-medium text-gris mb-1">Action</label>
            <input id="filtre-action" type="search" x-model="filtres.action" list="actions-connu" placeholder="Ex : suspendre…"
                   class="w-full rounded-lg border border-gris/40 px-3 py-2 text-sm">
            <datalist id="actions-connu">
                <template x-for="a in actions" :key="a"><option :value="a"></option></template>
            </datalist>
        </div>
        <div>
            <label for="filtre-admin" class="block text-xs font-medium text-gris mb-1">Admin</label>
            <input id="filtre-admin" type="number" x-model="filtres.admin_id" min="1" placeholder="ID"
                   class="w-full rounded-lg border border-gris/40 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="filtre-debut" class="block text-xs font-medium text-gris mb-1">Du</label>
            <input id="filtre-debut" type="date" x-model="filtres.date_debut" class="w-full rounded-lg border border-gris/40 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="filtre-fin" class="block text-xs font-medium text-gris mb-1">Au</label>
            <input id="filtre-fin" type="date" x-model="filtres.date_fin" class="w-full rounded-lg border border-gris/40 px-3 py-2 text-sm">
        </div>
        <x-bouton type="submit">Filtrer</x-bouton>
    </form>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 8" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-14 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && items.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucune action enregistrée.
    </div>

    <div x-show="!chargement && items.length > 0" class="bg-white rounded-xl border border-encre/10 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-creme text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold">Date</th>
                    <th class="px-4 py-3 font-semibold">Admin</th>
                    <th class="px-4 py-3 font-semibold">Action</th>
                    <th class="px-4 py-3 font-semibold">Cible</th>
                    <th class="px-4 py-3 font-semibold">Motif</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="j in items" :key="j.id">
                    <tr class="border-t border-encre/10 align-top">
                        <td class="px-4 py-3 whitespace-nowrap text-gris" x-text="new Date(j.created_at).toLocaleString('fr-FR')"></td>
                        <td class="px-4 py-3" x-text="j.admin ? j.admin.nom : '—'"></td>
                        <td class="px-4 py-3 font-mono text-xs" x-text="j.action"></td>
                        <td class="px-4 py-3 text-gris" x-text="(j.cible_type || '') + ' #' + (j.cible_id ?? '')"></td>
                        <td class="px-4 py-3 text-gris max-w-xs"><span class="line-clamp-2" x-text="j.motif"></span></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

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
function adminJournal() {
    return {
        items: [], page: 1, pages: 1, chargement: true,
        filtres: { action: '', admin_id: '', date_debut: '', date_fin: '' },
        actions: ['suspendre_utilisateur', 'reactiver_utilisateur', 'masquer_annonce', 'afficher_annonce', 'supprimer_annonce', 'traiter_signalement', 'masquer_avis', 'afficher_avis'],

        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },

        async charger(p = 1) {
            this.chargement = true;
            const params = new URLSearchParams({ page: p });
            if (this.filtres.action) params.set('action', this.filtres.action);
            if (this.filtres.admin_id) params.set('admin_id', this.filtres.admin_id);
            if (this.filtres.date_debut) params.set('date_debut', this.filtres.date_debut);
            if (this.filtres.date_fin) params.set('date_fin', this.filtres.date_fin);
            const { ok, data } = await api('/api/admin/journal?' + params);
            if (ok && data) {
                this.items = data.data || [];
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
