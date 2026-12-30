@extends('layouts.app')

@section('titre', 'Administration — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminDashboard()">
    <h1 class="text-2xl font-bold mb-6">Tableau de bord</h1>

    <div x-show="chargement" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <template x-for="i in 8" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-28 animate-pulse"></div></template>
    </div>

    <template x-if="!chargement && donnees">
        <div class="space-y-8">
            {{-- Comptes --}}
            <div>
                <h2 class="font-bold mb-3">Comptes utilisateurs</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('admin.utilisateurs') }}" class="bg-white rounded-xl border border-encre/10 p-5 hover:border-foret transition-colors">
                        <p class="text-3xl font-bold text-foret" x-text="donnees.comptes.total"></p>
                        <p class="text-sm text-gris">Total</p>
                    </a>
                    <template x-for="(total, role) in donnees.comptes.par_role" :key="role">
                        <a :href="'/admin/utilisateurs?role=' + role" class="bg-white rounded-xl border border-encre/10 p-5 hover:border-foret transition-colors">
                            <p class="text-3xl font-bold text-foret" x-text="total"></p>
                            <p class="text-sm text-gris" x-text="labelRole(role)"></p>
                        </a>
                    </template>
                </div>
            </div>

            {{-- Activité --}}
            <div>
                <h2 class="font-bold mb-3">Activité</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="{{ route('admin.annonces', ['statut' => 'active']) }}" class="bg-white rounded-xl border border-encre/10 p-5 hover:border-foret transition-colors">
                        <p class="text-3xl font-bold" x-text="donnees.annonces_actives"></p>
                        <p class="text-sm text-gris">Annonces actives</p>
                    </a>
                    <a href="{{ route('admin.stocks') }}" class="bg-white rounded-xl border border-encre/10 p-5 hover:border-foret transition-colors">
                        <p class="text-3xl font-bold" x-text="donnees.besoins_ouverts"></p>
                        <p class="text-sm text-gris">Besoins ouverts</p>
                    </a>
                    <a href="{{ route('admin.moderation') }}" class="bg-white rounded-xl border border-encre/10 p-5 hover:border-foret transition-colors">
                        <p class="text-3xl font-bold" :class="donnees.signalements_en_attente > 0 ? 'text-terre' : ''" x-text="donnees.signalements_en_attente"></p>
                        <p class="text-sm text-gris">Signalements en attente</p>
                    </a>
                    <div class="bg-white rounded-xl border border-encre/10 p-5">
                        <p class="text-3xl font-bold" x-text="donnees.avis_masques"></p>
                        <p class="text-sm text-gris">Avis masqués</p>
                    </div>
                </div>
            </div>

            {{-- Commandes par statut --}}
            <div>
                <h2 class="font-bold mb-3">Commandes par statut</h2>
                <div class="bg-white rounded-xl border border-encre/10 p-5">
                    <div class="flex flex-wrap gap-3">
                        <template x-for="(total, statut) in donnees.commandes_par_statut" :key="statut">
                            <a :href="'/admin/commandes?statut=' + statut" class="px-4 py-2 rounded-lg border border-encre/15 hover:border-foret text-sm">
                                <span class="font-bold" x-text="total"></span>
                                <span class="text-gris" x-text="' ' + labelStatut(statut)"></span>
                            </a>
                        </template>
                        <p x-show="Object.keys(donnees.commandes_par_statut).length === 0" class="text-sm text-gris">Aucune commande.</p>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <x-alerte x-show="erreur" x-text="erreur" type="erreur" x-cloak></x-alerte>
</section>
@endsection

@push('scripts')
<script>
function adminDashboard() {
    return {
        donnees: null, chargement: true, erreur: '',
        labelRole(r) { return { acheteur: 'Acheteurs', producteur: 'Producteurs', admin: 'Administrateurs' }[r] || r; },
        labelStatut(s) {
            return { en_attente: 'en attente', acceptee: 'acceptées', terminee: 'terminées', refusee: 'refusées', annulee: 'annulées' }[s] || s;
        },
        async init() {
            const { ok, data } = await api('/api/admin/indicateurs');
            if (ok && data) this.donnees = data;
            else this.erreur = 'Impossible de charger les indicateurs.';
            this.chargement = false;
        },
    };
}
</script>
@endpush
