@extends('layouts.app')

@section('titre', 'Mes propositions — Terrovia')

@section('contenu')
<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="mesPropositions()">
    <h1 class="text-2xl font-bold mb-2">Mes propositions</h1>
    <p class="text-gris text-sm mb-6">Propositions faites sur les besoins des acheteurs.</p>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-24 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && propositions.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucune proposition pour le moment. <a href="{{ route('besoins-achat') }}" class="text-foret hover:underline">Voir les besoins →</a>
    </div>

    <ul x-show="!chargement && propositions.length > 0" class="space-y-3">
        <template x-for="p in propositions" :key="p.id">
            <li class="bg-white rounded-xl border border-encre/10 p-4 md:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-semibold" x-text="p.besoin ? p.besoin.produit : 'Besoin'"></p>
                            <span :class="badgeClass(p.statut)" class="px-2.5 py-0.5 rounded-full text-xs font-medium border" x-text="statutLabel(p.statut)"></span>
                        </div>
                        <p class="text-sm text-gris mt-1" x-text="(p.quantite ?? '—') + ' ' + (p.besoin ? p.besoin.unite : '') + ' à ' + (p.prix_unitaire ?? 0).toLocaleString('fr-FR') + ' FCFA' + (p.annonce ? ' · ' + p.annonce.titre : '')"></p>
                        <p class="text-xs text-brume mt-1" x-show="p.besoin" x-text="'Limite : ' + new Date(p.besoin.date_expiration).toLocaleDateString('fr-FR') + (p.commande ? ' · Commande ' + p.commande.reference : '')"></p>
                    </div>
                    <div x-show="p.statut === 'en_attente'" class="shrink-0">
                        <x-bouton taille="petite" variante="secondaire" @click="retirer(p)" x-bind:disabled="enCours">Retirer</x-bouton>
                    </div>
                </div>
            </li>
        </template>
    </ul>

    <x-alerte x-show="message" x-text="message" x-cloak class="mt-4"></x-alerte>
</section>
@endsection

@push('scripts')
<script>
function mesPropositions() {
    return {
        propositions: [], chargement: true, enCours: false, message: '',
        statutLabel(s) {
            return { en_attente: 'En attente', retenue: 'Retenue', non_retenue: 'Non retenue' }[s] || s;
        },
        badgeClass(s) {
            return { en_attente: 'bg-paille text-terre border-terre', retenue: 'bg-foret-doux text-foret-fonce border-foret', non_retenue: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        async init() {
            const { ok, data } = await api('/api/producteur/propositions?per_page=30');
            if (ok) this.propositions = data?.data || [];
            this.chargement = false;
        },
        async retirer(p) {
            if (!confirm('Retirer cette proposition ?')) return;
            this.enCours = true;
            const { ok, data } = await api('/api/propositions/' + p.id + '/retirer', { method: 'PATCH' });
            if (ok) { this.message = 'Proposition retirée.'; await this.init(); }
            else { this.message = data?.message || 'Action impossible.'; }
            this.enCours = false;
        },
    };
}
</script>
@endpush
