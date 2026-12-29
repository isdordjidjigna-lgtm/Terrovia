@extends('layouts.app')

@section('titre', 'Propositions reçues — Terrovia')

@section('contenu')
<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="propositionsRecues({{ $besoinId }})">
    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-28 animate-pulse"></div></template>
    </div>

    <template x-if="!chargement && besoin">
        <div>
            <div class="mb-6">
                <p class="text-sm text-gris">Besoin</p>
                <h1 class="text-2xl font-bold" x-text="besoin.produit"></h1>
                <p class="text-gris text-sm" x-text="besoin.quantite + ' ' + besoin.unite + ' · statut : ' + statutLabel(besoin.statut)"></p>
            </div>

            <div x-show="propositions.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
                Aucune proposition reçue pour ce besoin.
            </div>

            <ul class="space-y-4">
                <template x-for="p in propositions" :key="p.id">
                    <li class="bg-white rounded-xl border border-encre/10 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="font-semibold" x-text="p.producteur ? p.producteur.nom : 'Producteur'"></p>
                                    <span :class="badgeClass(p.statut)" class="px-2.5 py-0.5 rounded-full text-xs font-medium border" x-text="statutLabel(p.statut)"></span>
                                </div>
                                <p class="text-sm text-gris mt-1" x-text="p.producteur ? p.producteur.ville + ', ' + p.producteur.region : ''"></p>
                                <p class="text-sm mt-2">
                                    <span class="font-bold text-foret" x-text="(p.quantite ?? '—') + ' ' + (p.annonce ? p.annonce.unite || '' : '')"></span>
                                    <span class="text-gris">à</span>
                                    <span class="font-bold" x-text="(p.prix_unitaire ?? 0).toLocaleString('fr-FR') + ' FCFA'"></span>
                                    <span x-show="p.annonce && p.annonce.titre" class="text-xs text-brume" x-text="' · ' + p.annonce.titre"></span>
                                </p>
                                <p x-show="p.message" class="text-sm text-gris mt-2 italic" x-text="'« ' + p.message + ' »'"></p>
                            </div>
                            <div x-show="p.statut === 'en_attente' && besoin.statut === 'ouvert'" class="shrink-0">
                                <x-bouton taille="petite" @click="retenir(p)" x-bind:disabled="enCours">Retenir</x-bouton>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>

            <x-alerte x-show="message" x-text="message" x-cloak class="mt-4"></x-alerte>
        </div>
    </template>
</section>
@endsection

@push('scripts')
<script>
function propositionsRecues(besoinId) {
    return {
        besoin: null, propositions: [], chargement: true, enCours: false, message: '',
        statutLabel(s) {
            return { en_attente: 'En attente', retenue: 'Retenue', non_retenue: 'Non retenue' }[s] || s;
        },
        badgeClass(s) {
            return { en_attente: 'bg-paille text-terre border-terre', retenue: 'bg-foret-doux text-foret-fonce border-foret', non_retenue: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        async init() {
            const { ok, data } = await api('/api/besoins/' + besoinId + '/propositions');
            if (ok && data) {
                this.besoin = data.besoin;
                this.propositions = data.propositions || [];
            }
            this.chargement = false;
        },
        async retenir(p) {
            if (!confirm('Retenir cette proposition ? Une commande sera créée et les autres propositions seront refusées.')) return;
            this.enCours = true; this.message = '';
            const { ok, data } = await api('/api/propositions/' + p.id + '/retenir', { method: 'PATCH' });
            if (ok) {
                this.message = 'Proposition retenue — commande ' + (data?.commande?.reference || '') + ' créée.';
                await this.init();
            } else {
                this.message = data?.message || 'Action impossible.';
            }
            this.enCours = false;
        },
    };
}
</script>
@endpush
