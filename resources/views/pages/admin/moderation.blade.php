@extends('layouts.app')

@section('titre', 'Modération — Administration Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminModeration()">
    <h1 class="text-2xl font-bold mb-2">Modération</h1>

    {{-- Onglets --}}
    <div class="flex gap-2 mb-6" role="tablist">
        <button @click="onglet = 'signalements'" role="tab" :aria-selected="onglet === 'signalements'"
                :class="onglet === 'signalements' ? 'bg-foret text-creme' : 'border border-encre/15 bg-white'"
                class="px-4 py-2 rounded-lg text-sm font-medium">Signalements</button>
        <button @click="onglet = 'avis'; chargerAvis(1)" role="tab" :aria-selected="onglet === 'avis'"
                :class="onglet === 'avis' ? 'bg-foret text-creme' : 'border border-encre/15 bg-white'"
                class="px-4 py-2 rounded-lg text-sm font-medium">Avis</button>
    </div>

    {{-- ============ SIGNALLEMENTS ============ --}}
    <div x-show="onglet === 'signalements'">
        <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 flex flex-wrap gap-3 items-end" @submit.prevent="chargerSig(1)">
            <div>
                <label for="filtre-sig-statut" class="block text-xs font-medium text-gris mb-1">Statut</label>
                <select id="filtre-sig-statut" x-model="filtreSig.statut" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
                    <option value="">Tous</option>
                    <option value="ouvert">Ouvert</option>
                    <option value="en_cours">En cours</option>
                    <option value="traite">Traité</option>
                    <option value="rejete">Rejeté</option>
                </select>
            </div>
            <x-bouton type="submit" taille="petite">Filtrer</x-bouton>
        </form>

        <div x-show="chargementSig" class="space-y-3">
            <template x-for="i in 4" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-24 animate-pulse"></div></template>
        </div>

        <div x-show="!chargementSig && sigs.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
            Aucun signalement.
        </div>

        <ul x-show="!chargementSig && sigs.length > 0" class="space-y-3">
            <template x-for="s in sigs" :key="s.id">
                <li class="bg-white rounded-xl border border-encre/10 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold" x-text="'#' + s.id"></span>
                                <span :class="badgeSig(s.statut)" class="px-2 py-0.5 rounded-full text-xs font-medium border" x-text="labelSig(s.statut)"></span>
                            </div>
                            <p class="text-sm mt-1"><span class="text-gris">Motif :</span> <span class="font-medium" x-text="s.motif"></span></p>
                            <p class="text-sm text-gris" x-text="s.description || '—'"></p>
                            <p class="text-xs text-brume mt-1">
                                <span x-text="'Par ' + (s.auteur ? s.auteur.nom : '—') + ' · ' + new Date(s.created_at).toLocaleDateString('fr-FR')"></span>
                                <template x-if="s.annonce"><span> · Annonce : <span x-text="s.annonce.titre"></span></template>
                                <template x-if="s.compte_vise"><span> · Compte : <span x-text="s.compte_vise.nom"></span></template>
                            </p>
                            <p x-show="s.decision_motif" class="text-xs text-gris mt-1" x-text="'Décision : ' + s.decision_motif"></p>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <template x-if="s.statut === 'ouvert'">
                                <button @click="deciderSig(s, 'en_cours')" class="px-3 py-1.5 rounded-lg border border-encre/20 text-xs font-medium hover:border-foret">En cours</button>
                            </template>
                            <template x-if="['ouvert','en_cours'].includes(s.statut)">
                                <button @click="deciderSig(s, 'traite')" class="px-3 py-1.5 rounded-lg bg-foret text-creme text-xs font-medium hover:bg-foret-fonce">Traiter</button>
                                <button @click="deciderSig(s, 'rejete')" class="px-3 py-1.5 rounded-lg border border-terre/40 text-terre text-xs font-medium hover:bg-paille/40">Rejeter</button>
                            </template>
                            <template x-if="s.annonce_id">
                                <button @click="actionCible(s, 'annonce')" class="px-3 py-1.5 rounded-lg border border-terre/40 text-terre text-xs font-medium hover:bg-paille/40">Masquer l'annonce</button>
                            </template>
                            <template x-if="s.compte_vise_id">
                                <button @click="actionCible(s, 'compte')" class="px-3 py-1.5 rounded-lg border border-terre/40 text-terre text-xs font-medium hover:bg-paille/40">Suspendre le compte</button>
                            </template>
                        </div>
                    </div>
                </li>
            </template>
        </ul>

        <nav x-show="!chargementSig && pagesSig > 1" class="flex items-center justify-center gap-1 mt-8" aria-label="Pagination signalements">
            <template x-for="p in pagesSigListe" :key="p">
                <button @click="chargerSig(p)" :class="p === pageSig ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret bg-white'"
                        class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
            </template>
        </nav>
    </div>

    {{-- ============ AVIS ============ --}}
    <div x-show="onglet === 'avis'">
        <form class="bg-white rounded-xl border border-encre/10 p-4 mb-6 flex flex-wrap gap-3 items-end" @submit.prevent="chargerAvis(1)">
            <div>
                <label for="filtre-avis" class="block text-xs font-medium text-gris mb-1">Visibilité</label>
                <select id="filtre-avis" x-model="filtreAvis.masque" class="rounded-lg border border-gris/40 px-3 py-2 text-sm bg-white">
                    <option value="">Tous</option>
                    <option value="false">Affichés</option>
                    <option value="true">Masqués</option>
                </select>
            </div>
            <input type="search" x-model="filtreAvis.q" placeholder="Commentaire…" aria-label="Recherche commentaire"
                   class="rounded-lg border border-gris/40 px-3 py-2 text-sm">
            <x-bouton type="submit" taille="petite">Filtrer</x-bouton>
        </form>

        <div x-show="chargementAvis" class="space-y-3">
            <template x-for="i in 4" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-20 animate-pulse"></div></template>
        </div>

        <div x-show="!chargementAvis && avis.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
            Aucun avis ne correspond.
        </div>

        <ul x-show="!chargementAvis && avis.length > 0" class="space-y-3">
            <template x-for="a in avis" :key="a.id">
                <li class="bg-white rounded-xl border border-encre/10 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-terre" aria-hidden="true" x-text="'★'.repeat(a.note) + '☆'.repeat(5 - a.note)"></span>
                                <span class="text-xs text-gris" x-text="a.note + '/5'"></span>
                                <span x-show="a.masque" class="px-2 py-0.5 rounded-full text-xs font-medium border bg-paille text-terre border-terre">Masqué</span>
                            </div>
                            <p class="text-sm mt-1 whitespace-pre-line" x-text="a.commentaire || '—'"></p>
                            <p class="text-xs text-brume mt-1">
                                <span x-text="(a.auteur ? a.auteur.nom : '—') + ' → ' + (a.destinataire ? a.destinataire.nom : '—') + ' · ' + new Date(a.created_at).toLocaleDateString('fr-FR')"></span>
                                <template x-if="a.commande && a.commande.annonce"><span> · <span x-text="a.commande.annonce.titre"></span></span></template>
                            </p>
                        </div>
                        <div class="shrink-0">
                            <button x-show="!a.masque" @click="demanderAvis(a, true)" class="px-3 py-1.5 rounded-lg border border-terre/40 text-terre text-xs font-medium hover:bg-paille/40">Masquer</button>
                            <button x-show="a.masque" @click="demanderAvis(a, false)" class="px-3 py-1.5 rounded-lg border border-foret/40 text-foret text-xs font-medium hover:bg-foret-doux">Afficher</button>
                        </div>
                    </div>
                </li>
            </template>
        </ul>

        <nav x-show="!chargementAvis && pagesAvis > 1" class="flex items-center justify-center gap-1 mt-8" aria-label="Pagination avis">
            <template x-for="p in pagesAvisListe" :key="p">
                <button @click="chargerAvis(p)" :class="p === pageAvis ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret bg-white'"
                        class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
            </template>
        </nav>
    </div>

    <x-alerte x-show="message" x-text="message" x-cloak class="mt-4"></x-alerte>
    <x-dialogue-motif />
</section>
@endsection

@push('scripts')
<script>
function adminModeration() {
    return {
        onglet: 'signalements',
        sigs: [], pageSig: 1, pagesSig: 1, chargementSig: true,
        filtreSig: { statut: '' },
        avis: [], pageAvis: 1, pagesAvis: 1, chargementAvis: false, filtreAvis: { masque: '', q: '' },
        message: '',
        dialogue: motifDialog(),

        get pagesSigListe() { return Array.from({ length: this.pagesSig }, (_, i) => i + 1); },
        get pagesAvisListe() { return Array.from({ length: this.pagesAvis }, (_, i) => i + 1); },
        labelSig(s) { return { ouvert: 'Ouvert', en_cours: 'En cours', traite: 'Traité', rejete: 'Rejeté' }[s] || s; },
        badgeSig(s) {
            return { ouvert: 'bg-paille text-terre border-terre', en_cours: 'bg-sable/60 text-terre border-terre/40', traite: 'bg-foret-doux text-foret-fonce border-foret', rejete: 'bg-encre/5 text-gris border-encre/20' }[s] || 'bg-creme text-gris border-gris/40';
        },

        // ---------- Signalements ----------
        async chargerSig(p = 1) {
            this.chargementSig = true;
            const params = new URLSearchParams({ page: p });
            if (this.filtreSig.statut) params.set('statut', this.filtreSig.statut);
            const { ok, data } = await api('/api/admin/signalements?' + params);
            if (ok && data) {
                this.sigs = data.data || [];
                this.pageSig = data.current_page || 1;
                this.pagesSig = data.last_page || 1;
            }
            this.chargementSig = false;
        },

        deciderSig(s, statut) {
            const libelles = {
                en_cours: ['Passer en cours', `Le signalement #${s.id} sera marqué « en cours ». Le motif est facultatif côté API mais conservé au journal.`],
                traite: ['Marquer comme traité', `Le signalement #${s.id} sera clôturé comme traité. L'auteur sera notifié.`],
                rejete: ['Rejeter le signalement', `Le signalement #${s.id} sera rejeté. L'auteur sera notifié.`],
            };
            const [titre, description] = libelles[statut];
            this.dialogue.ouvrir(titre, description, async (motif) => {
                const { ok, data } = await api('/api/admin/signalements/' + s.id, {
                    method: 'PATCH',
                    body: { statut, decision_motif: motif },
                });
                if (ok) {
                    s.statut = statut;
                    s.decision_motif = motif;
                    this.message = data?.message || 'Fait.';
                    return true;
                }
                return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
            });
        },

        // Action de modération directe sur la cible du signalement.
        actionCible(s, type) {
            if (type === 'annonce') {
                this.dialogue.ouvrir('Masquer l’annonce', `Masquer l'annonce « ${s.annonce ? s.annonce.titre : ''} » signalée dans le signalement #${s.id}.`, async (motif) => {
                    const { ok, data } = await api('/api/admin/annonces/' + s.annonce_id + '/masquer', { method: 'PATCH', body: { motif } });
                    if (ok) { this.message = data?.message || 'Annonce masquée.'; return true; }
                    return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
                });
            } else {
                this.dialogue.ouvrir('Suspendre le compte', `Suspendre le compte « ${s.compte_vise ? s.compte_vise.nom : ''} » signalé dans le signalement #${s.id}. Ses sessions seront révoquées.`, async (motif) => {
                    const { ok, data } = await api('/api/admin/utilisateurs/' + s.compte_vise_id + '/suspendre', { method: 'PATCH', body: { motif } });
                    if (ok) { this.message = data?.message || 'Compte suspendu.'; return true; }
                    return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
                });
            }
        },

        // ---------- Avis ----------
        async chargerAvis(p = 1) {
            this.chargementAvis = true;
            const params = new URLSearchParams({ page: p });
            if (this.filtreAvis.masque !== '') params.set('masque', this.filtreAvis.masque);
            if (this.filtreAvis.q) params.set('q', this.filtreAvis.q);
            const { ok, data } = await api('/api/admin/avis?' + params);
            if (ok && data) {
                this.avis = data.data || [];
                this.pageAvis = data.current_page || 1;
                this.pagesAvis = data.last_page || 1;
            }
            this.chargementAvis = false;
        },

        demanderAvis(a, masquer) {
            this.dialogue.ouvrir(
                masquer ? 'Masquer l’avis' : 'Réafficher l’avis',
                masquer ? `L'avis #${a.id} (${a.note}/5) ne sera plus visible publiquement.` : `L'avis #${a.id} redeviendra visible.`,
                async (motif) => {
                    const { ok, data } = await api(`/api/admin/avis/${a.id}/${masquer ? 'masquer' : 'afficher'}`, { method: 'PATCH', body: { motif } });
                    if (ok) {
                        a.masque = masquer;
                        this.message = data?.message || 'Fait.';
                        return true;
                    }
                    return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
                }
            );
        },

        init() { this.chargerSig(); },
    };
}
</script>
@endpush
