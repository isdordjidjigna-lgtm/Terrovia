@extends('layouts.app')

@section('titre', 'Commande — Terrovia')

@section('contenu')
<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="commandeShow({{ $commandeId }})">
    <div x-show="chargement" class="space-y-4">
        <div class="bg-white rounded-xl border border-encre/10 h-40 animate-pulse"></div>
        <div class="bg-white rounded-xl border border-encre/10 h-32 animate-pulse"></div>
    </div>

    <div x-show="!chargement && erreur" class="bg-white rounded-xl border border-encre/10 p-10 text-center">
        <p class="font-semibold text-terre" x-text="erreur"></p>
        <a href="{{ url()->previous() }}" class="text-foret text-sm hover:underline mt-2 inline-block">← Retour</a>
    </div>

    <template x-if="!chargement && commande">
        <div class="space-y-6">
            {{-- En-tête --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gris">Commande</p>
                        <h1 class="text-2xl font-bold" x-text="commande.reference"></h1>
                        <p class="text-sm text-gris mt-1" x-text="commande.annonce ? commande.annonce.titre : ''"></p>
                    </div>
                    <span :class="badgeClass(commande.statut)" class="px-3 py-1 rounded-full text-sm font-medium border" x-text="badgeLabel(commande.statut)"></span>
                </div>

                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 text-sm">
                    <div><dt class="text-gris">Quantité</dt><dd class="font-semibold" x-text="commande.quantite + ' ' + (commande.annonce ? commande.annonce.unite : '')"></dd></div>
                    <div><dt class="text-gris">Prix convenu</dt><dd class="font-semibold" x-text="commande.prix_convenu ? commande.prix_convenu.toLocaleString('fr-FR') + ' FCFA' : 'En attente'"></dd></div>
                    <div><dt class="text-gris">Montant</dt><dd class="font-semibold text-foret" x-text="(commande.montant_indicatif ?? 0).toLocaleString('fr-FR') + ' FCFA'"></dd></div>
                    <div><dt class="text-gris">Créée le</dt><dd class="font-semibold" x-text="new Date(commande.created_at).toLocaleDateString('fr-FR')"></dd></div>
                </dl>
            </div>

            {{-- Coordonnées : seulement si l'API les renvoie (acceptee/terminee) --}}
            <div x-show="commande.coordonnees_visibles" class="bg-foret-doux/50 rounded-xl border border-foret/30 p-6">
                <h2 class="font-bold mb-3">Coordonnées</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div x-show="commande.acheteur">
                        <p class="font-semibold" x-text="'Acheteur : ' + commande.acheteur.nom"></p>
                        <p class="text-gris" x-text="[commande.acheteur.ville, commande.acheteur.region].filter(Boolean).join(', ')"></p>
                        <p class="text-gris" x-show="commande.acheteur.telephone" x-text="commande.acheteur.telephone"></p>
                        <p class="text-gris" x-show="commande.acheteur.email" x-text="commande.acheteur.email"></p>
                    </div>
                    <div x-show="commande.producteur">
                        <p class="font-semibold" x-text="'Producteur : ' + commande.producteur.nom"></p>
                        <p class="text-gris" x-text="[commande.producteur.ville, commande.producteur.region].filter(Boolean).join(', ')"></p>
                        <p class="text-gris" x-show="commande.producteur.telephone" x-text="commande.producteur.telephone"></p>
                        <p class="text-gris" x-show="commande.producteur.email" x-text="commande.producteur.email"></p>
                    </div>
                </div>
            </div>
            <div x-show="!commande.coordonnees_visibles" class="bg-white rounded-xl border border-encre/10 p-4 text-sm text-gris">
                🔒 Les coordonnées seront visibles une fois la commande acceptée.
            </div>

            {{-- Actions selon rôle et statut --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6 space-y-4">
                <h2 class="font-bold">Actions</h2>

                {{-- Producteur : accepter / refuser --}}
                <div x-show="estProducteur && commande.statut === 'en_attente'" class="flex flex-wrap gap-3">
                    <x-bouton @click="accepter()" x-bind:disabled="enCours">Accepter la commande</x-bouton>
                    <x-bouton variante="danger" @click="motifAction = 'refuser'; motifTexte = ''">Refuser</x-bouton>
                </div>

                {{-- Annulation (en_attente ou acceptee, parties) --}}
                <div x-show="['en_attente','acceptee'].includes(commande.statut)" class="flex flex-wrap gap-3">
                    <x-bouton variante="secondaire" @click="motifAction = 'annuler'; motifTexte = ''">Annuler la commande</x-bouton>
                </div>

                {{-- Acheteur : confirmer réception --}}
                <div x-show="estAcheteur && commande.statut === 'acceptee'">
                    <x-bouton @click="confirmer()" x-bind:disabled="enCours">Confirmer la réception</x-bouton>
                </div>

                {{-- Motif obligatoire (refus / annulation) --}}
                <div x-show="motifAction" x-cloak class="border-t border-encre/10 pt-4 space-y-3">
                    <label class="block text-sm font-medium" x-text="motifAction === 'refuser' ? 'Motif du refus (obligatoire)' : 'Motif de l’annulation (obligatoire)'"></label>
                    <textarea x-model="motifTexte" rows="2" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-foret/40" placeholder="Expliquez le motif…"></textarea>
                    <div class="flex gap-3">
                        <x-bouton @click="envoyerMotif()" x-bind:disabled="enCours || !motifTexte.trim()">Confirmer</x-bouton>
                        <x-bouton variante="secondaire" @click="motifAction = null">Retour</x-bouton>
                    </div>
                </div>

                <x-alerte x-show="messageAction" x-text="messageAction" x-cloak ></x-alerte>
            </div>

            {{-- Historique --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <h2 class="font-bold mb-4">Historique</h2>
                <ul class="space-y-3">
                    <template x-for="h in historique" :key="h.id">
                        <li class="flex items-start gap-3 text-sm">
                            <span class="mt-1 w-2 h-2 rounded-full bg-foret shrink-0"></span>
                            <div>
                                <p><span class="font-medium" x-text="labelStatut(h.ancien_statut) + ' → ' + labelStatut(h.nouveau_statut)"></span></p>
                                <p class="text-xs text-gris" x-text="h.motif + ' · ' + new Date(h.created_at).toLocaleString('fr-FR')"></p>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            {{-- Avis (commande terminée) --}}
            <div x-show="commande.statut === 'terminee'" class="bg-white rounded-xl border border-encre/10 p-6" x-data="avisForm()">
                <h2 class="font-bold mb-1">Laisser un avis</h2>
                <p class="text-sm text-gris mb-4">Évaluez l'autre partie de la transaction.</p>

                <div x-show="!avisDejaLaisse" class="space-y-4">
                    <fieldset>
                        <legend class="text-sm font-medium mb-2">Note <span class="text-terre">*</span></legend>
                        <div class="flex gap-1" role="radiogroup" aria-label="Note de 1 à 5">
                            <template x-for="i in 5" :key="i">
                                <label class="cursor-pointer p-1">
                                    <input type="radio" name="note" :value="i" x-model.number="note" class="sr-only" :aria-label="i + ' étoile' + (i > 1 ? 's' : '')">
                                    <span class="text-3xl" :class="i <= note ? 'text-terre' : 'text-brume/40'" aria-hidden="true">★</span>
                                </label>
                            </template>
                        </div>
                    </fieldset>
                    <div>
                        <label for="commentaire" class="block text-sm font-medium mb-1">Commentaire (facultatif)</label>
                        <textarea id="commentaire" x-model="commentaire" rows="3" maxlength="1000" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm"></textarea>
                    </div>
                    <x-bouton @click="envoyer()" x-bind:disabled="enCours || !note">Envoyer l'avis</x-bouton>
                </div>
                <x-alerte x-show="avisDejaLaisse" type="succes" x-cloak >Merci, votre avis a été enregistré.</x-alerte>
                <x-alerte x-show="erreurAvis" x-text="erreurAvis" type="erreur" x-cloak ></x-alerte>
            </div>
        </div>
    </template>
</section>
@endsection

@push('scripts')
<script>
function commandeShow(id) {
    return {
        commande: null, historique: [], chargement: true, erreur: '',
        motifAction: null, motifTexte: '', enCours: false, messageAction: '',
        userRole: '{{ auth()->user()->role }}',
        estAcheteur: false, estProducteur: false,

        badgeClass(s) {
            return { en_attente: 'bg-paille text-terre border-terre', acceptee: 'bg-foret-doux text-foret-fonce border-foret', terminee: 'bg-foret-doux text-foret-fonce border-foret', refusee: 'bg-paille/60 text-terre border-terre/60', annulee: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        badgeLabel(s) {
            return { en_attente: 'En attente', acceptee: 'Acceptée', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée' }[s] || s;
        },
        labelStatut(s) { return s === 'aucune' ? 'Création' : this.badgeLabel(s); },

        async init() {
            const { ok, data } = await api('/api/commandes/' + id);
            if (ok && data) {
                this.commande = data.commande;
                this.historique = data.historique || [];
                this.estAcheteur = this.userRole === 'acheteur';
                this.estProducteur = this.userRole === 'producteur';
            } else {
                this.erreur = data?.message || 'Commande introuvable.';
            }
            this.chargement = false;
        },

        async rafraichir() {
            const { ok, data } = await api('/api/commandes/' + id);
            if (ok && data) { this.commande = data.commande; this.historique = data.historique || []; }
        },

        async accepter() {
            this.enCours = true; this.messageAction = '';
            const { ok, status, data } = await api('/api/commandes/' + id + '/accepter', { method: 'PATCH' });
            if (ok) { this.messageAction = 'Commande acceptée.'; await this.rafraichir(); }
            else { this.messageAction = data?.message || 'Action impossible.'; }
            this.enCours = false;
        },

        async confirmer() {
            this.enCours = true; this.messageAction = '';
            const { ok, data } = await api('/api/commandes/' + id + '/confirmer-reception', { method: 'PATCH' });
            if (ok) { this.messageAction = 'Réception confirmée. Merci !'; await this.rafraichir(); }
            else { this.messageAction = data?.message || 'Action impossible.'; }
            this.enCours = false;
        },

        async envoyerMotif() {
            this.enCours = true; this.messageAction = '';
            const url = this.motifAction === 'refuser' ? '/refuser' : '/annuler';
            const { ok, data } = await api('/api/commandes/' + id + url, { method: 'PATCH', body: { motif: this.motifTexte.trim() } });
            if (ok) { this.motifAction = null; this.messageAction = data?.message || 'Fait.'; await this.rafraichir(); }
            else { this.messageAction = data?.message || 'Action impossible.'; }
            this.enCours = false;
        },
    };
}

function avisForm() {
    return {
        note: 0, commentaire: '', enCours: false, erreurAvis: '', avisDejaLaisse: false,
        async envoyer() {
            this.enCours = true; this.erreurAvis = '';
            const { ok, data } = await api('/api/commandes/' + {{ $commandeId }} + '/avis', {
                method: 'POST', body: { note: this.note, commentaire: this.commentaire || null },
            });
            if (ok) this.avisDejaLaisse = true;
            else this.erreurAvis = data?.message || 'Impossible d’enregistrer l’avis.';
            this.enCours = false;
        },
    };
}
</script>
@endpush
