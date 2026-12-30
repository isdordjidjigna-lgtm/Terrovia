@extends('layouts.app')

@section('titre', 'Utilisateurs — Administration Terrovia')

@section('contenu')
@php $monId = auth()->id(); @endphp
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminUsers({{ $monId }})">
    <h1 class="text-2xl font-bold mb-6">Utilisateurs</h1>

    {{-- Filtres --}}
    <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-3" @submit.prevent="charger(1)">
        <input type="search" x-model="filtres.q" placeholder="Nom, email, téléphone…" aria-label="Recherche"
               class="rounded-lg border border-gris/40 px-3 py-2 text-sm">
        <select x-model="filtres.role" aria-label="Rôle" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
            <option value="">Tous les rôles</option>
            <option value="acheteur">Acheteur</option>
            <option value="producteur">Producteur</option>
            <option value="admin">Administrateur</option>
        </select>
        <select x-model="filtres.statut" aria-label="Statut" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
            <option value="">Tous les statuts</option>
            <option value="actif">Actif</option>
            <option value="suspendu">Suspendu</option>
        </select>
        <x-bouton type="submit">Filtrer</x-bouton>
    </form>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 8" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-14 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && items.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucun utilisateur ne correspond.
    </div>

    {{-- Liste : tableau desktop / cartes mobile --}}
    <div x-show="!chargement && items.length > 0" class="bg-white rounded-xl border border-encre/10 overflow-hidden">
        <table class="hidden md:table w-full text-sm">
            <thead class="bg-creme text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold">Nom</th>
                    <th class="px-4 py-3 font-semibold">Contact</th>
                    <th class="px-4 py-3 font-semibold">Rôle</th>
                    <th class="px-4 py-3 font-semibold">Statut</th>
                    <th class="px-4 py-3 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="u in items" :key="u.id">
                    <tr class="border-t border-encre/10 align-top">
                        <td class="px-4 py-3">
                            <p class="font-medium" x-text="u.nom"></p>
                            <p class="text-xs text-gris" x-text="[u.ville, u.region].filter(Boolean).join(', ')"></p>
                        </td>
                        <td class="px-4 py-3">
                            <p x-text="u.email || '—'"></p>
                            <p class="text-xs text-gris" x-text="u.telephone"></p>
                        </td>
                        <td class="px-4 py-3" x-text="labelRole(u.role)"></td>
                        <td class="px-4 py-3">
                            <span :class="u.statut === 'actif' ? 'bg-foret-doux text-foret-fonce border-foret' : 'bg-paille text-terre border-terre'"
                                  class="px-2 py-0.5 rounded-full text-xs font-medium border" x-text="u.statut === 'actif' ? 'Actif' : 'Suspendu'"></span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <template x-if="u.statut === 'actif' && u.id !== monId">
                                <button @click="demanderAction(u, 'suspendre')" class="text-xs text-terre hover:underline">Suspendre</button>
                            </template>
                            <template x-if="u.statut !== 'actif'">
                                <button @click="demanderAction(u, 'reactiver')" class="text-xs text-foret hover:underline">Réactiver</button>
                            </template>
                            <span x-show="u.id === monId" class="text-xs text-gris">(vous)</span>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>

        {{-- Cartes mobile --}}
        <ul class="md:hidden divide-y divide-encre/10">
            <template x-for="u in items" :key="'m'+u.id">
                <li class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-medium" x-text="u.nom"></p>
                            <p class="text-xs text-gris" x-text="u.email || u.telephone"></p>
                        </div>
                        <span :class="u.statut === 'actif' ? 'bg-foret-doux text-foret-fonce border-foret' : 'bg-paille text-terre border-terre'"
                              class="px-2 py-0.5 rounded-full text-xs font-medium border shrink-0" x-text="u.statut === 'actif' ? 'Actif' : 'Suspendu'"></span>
                    </div>
                    <p class="text-xs text-gris mt-1" x-text="labelRole(u.role) + ' · ' + [u.ville, u.region].filter(Boolean).join(', ')"></p>
                    <div class="mt-2">
                        <template x-if="u.statut === 'actif' && u.id !== monId">
                            <button @click="demanderAction(u, 'suspendre')" class="text-xs text-terre hover:underline">Suspendre le compte</button>
                        </template>
                        <template x-if="u.statut !== 'actif'">
                            <button @click="demanderAction(u, 'reactiver')" class="text-xs text-foret hover:underline">Réactiver le compte</button>
                        </template>
                        <span x-show="u.id === monId" class="text-xs text-gris">(vous)</span>
                    </div>
                </li>
            </template>
        </ul>
    </div>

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
function adminUsers(monId) {
    return {
        items: [], page: 1, pages: 1, total: 0, chargement: true, message: '',
        monId,
        filtres: { q: '', role: '', statut: '' },
        dialogue: motifDialog(),

        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        labelRole(r) { return { acheteur: 'Acheteur', producteur: 'Producteur', admin: 'Administrateur' }[r] || r; },

        params() {
            const p = new URLSearchParams({ page: this.page });
            if (this.filtres.q) p.set('q', this.filtres.q);
            if (this.filtres.role) p.set('role', this.filtres.role);
            if (this.filtres.statut) p.set('statut', this.filtres.statut);
            return p;
        },

        async charger(p = 1) {
            this.chargement = true;
            const params = this.params();
            params.set('page', p);
            const { ok, data } = await api('/api/admin/utilisateurs?' + params);
            if (ok && data) {
                this.items = data.data || [];
                this.page = data.current_page || 1;
                this.pages = data.last_page || 1;
                this.total = data.total || 0;
            }
            this.chargement = false;
        },

        demanderAction(u, action) {
            const suspendre = action === 'suspendre';
            this.dialogue.ouvrir(
                suspendre ? 'Suspendre le compte' : 'Réactiver le compte',
                suspendre
                    ? `Le compte de ${u.nom} sera suspendu immédiatement et ses sessions révoquées.`
                    : `Le compte de ${u.nom} redeviendra actif.`,
                async (motif) => {
                    const { ok, data } = await api(`/api/admin/utilisateurs/${u.id}/${action}`, { method: 'PATCH', body: { motif } });
                    if (ok) {
                        u.statut = suspendre ? 'suspendu' : 'actif';
                        this.message = data?.message || 'Fait.';
                        return true;
                    }
                    return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
                }
            );
        },

        init() {
            const url = new URL(location.href);
            this.filtres.role = url.searchParams.get('role') || '';
            this.charger();
        },
    };
}
</script>
@endpush
