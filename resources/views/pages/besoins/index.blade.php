@extends('layouts.app')

@section('titre', 'Mes besoins — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="mesBesoins()">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold">Mes besoins</h1>
        <button @click="formOuvert = !formOuvert" class="px-4 py-2 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce">
            <span x-text="formOuvert ? 'Fermer' : 'Publier un besoin'"></span>
        </button>
    </div>

    {{-- Formulaire de création (POST /api/besoins) --}}
    <div x-show="formOuvert" x-cloak class="bg-white rounded-xl border border-encre/10 p-6 mb-8">
        <h2 class="font-bold mb-4">Nouveau besoin d'achat</h2>
        <form @submit.prevent="publier()" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium mb-1">Produit recherché <span class="text-terre">*</span></label>
                <input x-model="form.produit" required maxlength="120" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Catégorie <span class="text-terre">*</span></label>
                <select x-model="form.categorie_id" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                    <option value="">Choisir…</option>
                    <template x-for="c in categories" :key="c.id"><option :value="c.id" x-text="c.nom"></option></template>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Quantité <span class="text-terre">*</span></label>
                <input type="number" x-model.number="form.quantite" min="0.01" step="any" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Unité <span class="text-terre">*</span></label>
                <select x-model="form.unite" required class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                    <template x-for="u in unites" :key="u"><option :value="u" x-text="u"></option></template>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Lieu de livraison <span class="text-terre">*</span></label>
                <input x-model="form.lieu_livraison" required maxlength="120" placeholder="Ville, région" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Date limite <span class="text-terre">*</span></label>
                <input type="date" x-model="form.date_expiration" required :min="demain" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Budget indicatif (FCFA)</label>
                <input type="number" x-model.number="form.budget_indicatif" min="0" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium mb-1">Description</label>
                <textarea x-model="form.description" rows="2" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2">
                <x-alerte x-show="erreurForm" x-text="erreurForm" type="erreur" x-cloak ></x-alerte>
                <x-bouton type="submit" x-bind:disabled="envoi">Publier le besoin</x-bouton>
            </div>
        </form>
    </div>

    {{-- Liste --}}
    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-24 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && besoins.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucun besoin publié pour le moment.
    </div>

    <ul x-show="!chargement && besoins.length > 0" class="space-y-3">
        <template x-for="b in besoins" :key="b.id">
            <li class="bg-white rounded-xl border border-encre/10 p-4 md:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-semibold" x-text="b.produit"></p>
                            <span :class="badgeClass(b.statut)" class="px-2.5 py-0.5 rounded-full text-xs font-medium border" x-text="badgeLabel(b.statut)"></span>
                        </div>
                        <p class="text-sm text-gris mt-1" x-text="b.quantite + ' ' + b.unite + ' · ' + b.lieu_livraison + ' · limite ' + dateCourte(b.date_expiration)"></p>
                        <p class="text-xs text-brume mt-1" x-text="b.propositions_count + ' proposition(s)'"></p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <a :href="'/besoins/' + b.id + '/propositions'" class="px-3 py-1.5 rounded-lg border border-encre/20 text-xs font-medium hover:border-foret hover:text-foret">Propositions</a>
                        <button x-show="b.statut === 'ouvert'" @click="annuler(b)" class="px-3 py-1.5 rounded-lg border border-terre/40 text-xs font-medium text-terre hover:bg-paille/40">Annuler</button>
                    </div>
                </div>
                {{-- Motif d'annulation --}}
                <div x-show="annulationBesoin === b.id" x-cloak class="mt-3 border-t border-encre/10 pt-3 space-y-2">
                    <label class="block text-sm font-medium">Motif de l'annulation (obligatoire)</label>
                    <textarea x-model="motifAnnulation" rows="2" class="w-full rounded-lg border border-gris/40 px-3 py-2 text-sm"></textarea>
                    <div class="flex gap-2">
                        <x-bouton taille="petite" @click="confirmerAnnulation(b)" x-bind:disabled="envoi || !motifAnnulation.trim()">Confirmer l'annulation</x-bouton>
                        <x-bouton taille="petite" variante="secondaire" @click="annulationBesoin = null">Retour</x-bouton>
                    </div>
                </div>
            </li>
        </template>
    </ul>
</section>
@endsection

@push('scripts')
<script>
function mesBesoins() {
    return {
        besoins: [], categories: [], chargement: true,
        formOuvert: false, envoi: false, erreurForm: '',
        annulationBesoin: null, motifAnnulation: '',
        unites: ['kg', 'g', 'sac', 'panier', 'caisse', 'litre', 'bidon', 'botte', 'regime', 'unite'],
        demain: new Date(Date.now() + 86400000).toISOString().slice(0, 10),
        form: { produit: '', categorie_id: '', quantite: '', unite: 'kg', lieu_livraison: '', date_expiration: '', budget_indicatif: '', description: '' },

        badgeClass(s) {
            return { ouvert: 'bg-paille text-terre border-terre', pourvu: 'bg-foret-doux text-foret-fonce border-foret', expire: 'bg-paille/60 text-terre border-terre/60', annule: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        badgeLabel(s) {
            return { ouvert: 'Ouvert', pourvu: 'Pourvu', expire: 'Expiré', annule: 'Annulé' }[s] || s;
        },
        dateCourte(d) { return d ? new Date(d).toLocaleDateString('fr-FR') : '—'; },

        async init() {
            const [b, c] = await Promise.all([api('/api/acheteur/besoins?per_page=20'), api('/api/categories')]);
            if (b.ok) this.besoins = b.data?.data || [];
            if (c.ok) this.categories = c.data?.categories || [];
            this.chargement = false;
        },

        async publier() {
            this.envoi = true; this.erreurForm = '';
            const corps = { ...this.form };
            if (corps.budget_indicatif === '') delete corps.budget_indicatif;
            if (corps.description === '') delete corps.description;
            const { ok, data } = await api('/api/besoins', { method: 'POST', body: corps });
            if (ok) {
                this.formOuvert = false;
                this.form = { produit: '', categorie_id: '', quantite: '', unite: 'kg', lieu_livraison: '', date_expiration: '', budget_indicatif: '', description: '' };
                this.init();
            } else {
                this.erreurForm = data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Erreur lors de la publication.');
            }
            this.envoi = false;
        },

        annuler(b) { this.annulationBesoin = b.id; this.motifAnnulation = ''; },

        async confirmerAnnulation(b) {
            this.envoi = true;
            const { ok, data } = await api('/api/besoins/' + b.id + '/annuler', { method: 'PATCH', body: { motif: this.motifAnnulation.trim() } });
            if (ok) { this.annulationBesoin = null; this.init(); }
            else { alert(data?.message || 'Action impossible.'); }
            this.envoi = false;
        },
    };
}
</script>
@endpush
