@extends('layouts.app')

@section('titre', 'Besoin d\'achat — Terrovia')

@section('contenu')
<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="besoinAchat({{ $besoinId }})">
    <div x-show="chargement" class="space-y-4">
        <div class="bg-white rounded-xl border border-encre/10 h-40 animate-pulse"></div>
        <div class="bg-white rounded-xl border border-encre/10 h-56 animate-pulse"></div>
    </div>

    <template x-if="!chargement && besoin">
        <div class="space-y-6">
            {{-- Détail du besoin --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-bold" x-text="besoin.produit"></h1>
                        <p class="text-gris text-sm mt-1" x-text="(besoin.categorie ? besoin.categorie.nom + ' · ' : '') + besoin.quantite + ' ' + besoin.unite"></p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium border bg-paille text-terre border-terre">Ouvert</span>
                </div>
                <dl class="grid grid-cols-2 gap-4 mt-5 text-sm">
                    <div><dt class="text-gris">Acheteur</dt><dd class="font-medium" x-text="besoin.acheteur ? besoin.acheteur.nom : ''"></dd></div>
                    <div><dt class="text-gris">Lieu de livraison</dt><dd class="font-medium" x-text="besoin.lieu_livraison"></dd></div>
                    <div><dt class="text-gris">Date limite</dt><dd class="font-medium" x-text="new Date(besoin.date_expiration).toLocaleDateString('fr-FR')"></dd></div>
                    <div><dt class="text-gris">Budget indicatif</dt><dd class="font-medium" x-text="besoin.budget_indicatif ? besoin.budget_indicatif.toLocaleString('fr-FR') + ' FCFA' : '—'"></dd></div>
                    <div x-show="besoin.description" class="col-span-2"><dt class="text-gris">Description</dt><dd class="mt-1" x-text="besoin.description"></dd></div>
                </dl>
            </div>

            {{-- Formulaire de proposition --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <h2 class="font-bold mb-4">Faire une proposition</h2>
                <form @submit.prevent="proposer()" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Annonce à proposer <span class="text-terre">*</span></label>
                        <select x-model="form.annonce_id" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                            <option value="">Choisir une de vos annonces…</option>
                            <template x-for="a in mesAnnonces" :key="a.id">
                                <option :value="a.id" x-text="a.titre + ' (' + a.quantite_disponible + ' ' + a.unite + ' dispo)'"></option>
                            </template>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Quantité proposée <span class="text-terre">*</span></label>
                            <input type="number" x-model.number="form.quantite" min="0.01" step="any" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Prix unitaire (FCFA) <span class="text-terre">*</span></label>
                            <input type="number" x-model.number="form.prix_unitaire" min="0.01" step="any" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Message (facultatif)</label>
                        <textarea x-model="form.message" rows="2" maxlength="500" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm"></textarea>
                    </div>
                    <x-alerte x-show="erreur" x-text="erreur" type="erreur" x-cloak ></x-alerte>
                    <x-alerte x-show="succes" type="succes" x-cloak >Proposition envoyée à l'acheteur.</x-alerte>
                    <x-bouton type="submit" x-bind:disabled="enCours || succes">Envoyer la proposition</x-bouton>
                </form>
            </div>
        </div>
    </template>
</section>
@endsection

@push('scripts')
<script>
function besoinAchat(besoinId) {
    return {
        besoin: null, mesAnnonces: [], chargement: true, enCours: false, erreur: '', succes: false,
        form: { annonce_id: '', quantite: '', prix_unitaire: '', message: '' },

        async init() {
            const [b, a] = await Promise.all([
                api('/api/besoins/' + besoinId),
                api('/api/mes-annonces?per_page=50'),
            ]);
            if (b.ok && b.data?.besoin) {
                this.besoin = b.data.besoin;
                this.form.quantite = b.data.besoin.quantite;
            }
            if (a.ok) this.mesAnnonces = (a.data?.data || []).filter(x => x.statut === 'active' && x.quantite_disponible > 0);
            this.chargement = false;
        },

        async proposer() {
            this.enCours = true; this.erreur = '';
            const { ok, data } = await api('/api/besoins/' + besoinId + '/propositions', {
                method: 'POST',
                body: { annonce_id: parseInt(this.form.annonce_id), quantite: parseFloat(this.form.quantite), prix_unitaire: parseFloat(this.form.prix_unitaire), message: this.form.message || null },
            });
            if (ok) this.succes = true;
            else this.erreur = data?.message || 'Impossible d’envoyer la proposition.';
            this.enCours = false;
        },
    };
}
</script>
@endpush
