@extends('layouts.app')

@section('titre', 'Annonce — Administration Terrovia')

@section('contenu')
<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="adminAnnonceDetail({{ $annonceId }})">
    <a href="{{ route('admin.annonces') }}" class="text-sm text-foret hover:underline">← Toutes les annonces</a>

    <div x-show="chargement" class="mt-6 space-y-4">
        <div class="bg-white rounded-xl border border-encre/10 h-48 animate-pulse"></div>
    </div>

    <div x-show="!chargement && erreur" class="mt-6 bg-white rounded-xl border border-encre/10 p-10 text-center">
        <p class="font-semibold text-terre" x-text="erreur"></p>
    </div>

    <template x-if="!chargement && annonce">
        <div class="mt-6 space-y-6">
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-bold" x-text="annonce.titre"></h1>
                        <p class="text-sm text-gris mt-1" x-text="annonce.categorie ? annonce.categorie.nom : ''"></p>
                    </div>
                    <span :class="badgeClass(annonce.statut)" class="px-3 py-1 rounded-full text-sm font-medium border" x-text="labelStatut(annonce.statut)"></span>
                </div>

                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 text-sm">
                    <div><dt class="text-gris">Quantité</dt><dd class="font-semibold" x-text="annonce.quantite_disponible + ' ' + annonce.unite"></dd></div>
                    <div><dt class="text-gris">Prix</dt><dd class="font-semibold" x-text="annonce.prix_unitaire.toLocaleString('fr-FR') + ' FCFA/' + annonce.unite"></dd></div>
                    <div><dt class="text-gris">Minimum</dt><dd class="font-semibold" x-text="annonce.quantite_min + ' ' + annonce.unite"></dd></div>
                    <div><dt class="text-gris">Disponibilité</dt><dd class="font-semibold" x-text="new Date(annonce.date_disponibilite).toLocaleDateString('fr-FR')"></dd></div>
                    <div><dt class="text-gris">Localité</dt><dd class="font-semibold" x-text="annonce.localite"></dd></div>
                    <div><dt class="text-gris">Région</dt><dd class="font-semibold" x-text="annonce.region"></dd></div>
                    <div><dt class="text-gris">Publiée le</dt><dd class="font-semibold" x-text="new Date(annonce.created_at).toLocaleDateString('fr-FR')"></dd></div>
                </dl>

                <div class="mt-6 border-t border-encre/10 pt-4">
                    <h2 class="font-bold mb-2">Description</h2>
                    <p class="text-sm whitespace-pre-line" x-text="annonce.description"></p>
                </div>

                <div class="mt-6 border-t border-encre/10 pt-4" x-show="annonce.producteur">
                    <h2 class="font-bold mb-2">Producteur</h2>
                    <p class="text-sm">
                        <span class="font-medium" x-text="annonce.producteur.nom"></span>
                        <span class="text-gris" x-text="' · ' + [annonce.producteur.ville, annonce.producteur.region].filter(Boolean).join(', ')"></span>
                    </p>
                    <p class="text-xs text-gris mt-1" x-text="[annonce.producteur.telephone, annonce.producteur.email].filter(Boolean).join(' · ')"></p>
                </div>
            </div>

            {{-- Actions de modération --}}
            <div class="bg-white rounded-xl border border-encre/10 p-6">
                <h2 class="font-bold mb-4">Modération</h2>
                <div class="flex flex-wrap gap-3">
                    <template x-if="annonce.statut === 'active' || annonce.statut === 'epuisee'">
                        <x-bouton variante="danger" @click="demanderAction('masquer')">Masquer l'annonce</x-bouton>
                    </template>
                    <template x-if="annonce.statut === 'masquee'">
                        <x-bouton @click="demanderAction('afficher')">Réafficher l'annonce</x-bouton>
                    </template>
                    <template x-if="annonce.statut !== 'retiree'">
                        <x-bouton variante="secondaire" @click="demanderAction('supprimer')">Retirer l'annonce</x-bouton>
                    </template>
                    <a :href="'/annonces/' + annonce.id" target="_blank" rel="noopener" class="px-5 py-2.5 rounded-lg border border-encre/20 text-sm font-medium hover:border-foret">Voir la page publique</a>
                </div>
            </div>
        </div>
    </template>

    <x-alerte x-show="message" x-text="message" x-cloak class="mt-4"></x-alerte>
    <x-dialogue-motif />
</section>
@endsection

@push('scripts')
<script>
function adminAnnonceDetail(id) {
    return {
        annonce: null, chargement: true, erreur: '', message: '',
        dialogue: motifDialog(),

        labelStatut(s) {
            return { active: 'Active', epuisee: 'Épuisée', masquee: 'Masquée', retiree: 'Retirée' }[s] || s;
        },
        badgeClass(s) {
            return { active: 'bg-foret-doux text-foret-fonce border-foret', epuisee: 'bg-sable/60 text-terre border-terre/40', masquee: 'bg-paille text-terre border-terre', retiree: 'bg-encre/5 text-gris border-encre/20' }[s] || 'bg-creme text-gris border-gris/40';
        },

        async init() {
            const { ok, data } = await api('/api/admin/annonces/' + id);
            if (ok && data) this.annonce = data.annonce;
            else this.erreur = data?.message || 'Annonce introuvable.';
            this.chargement = false;
        },

        demanderAction(action) {
            const libelles = {
                masquer: ['Masquer l’annonce', 'L’annonce disparaîtra du catalogue public.'],
                afficher: ['Réafficher l’annonce', 'L’annonce redeviendra visible dans le catalogue.'],
                supprimer: ['Retirer l’annonce', 'L’annonce sera définitivement retirée (statut « retirée »).'],
            };
            const [titre, description] = libelles[action];
            const method = action === 'supprimer' ? 'DELETE' : 'PATCH';
            const url = action === 'supprimer' ? `/api/admin/annonces/${this.annonce.id}` : `/api/admin/annonces/${this.annonce.id}/${action}`;
            this.dialogue.ouvrir(titre, description, async (motif) => {
                const { ok, data } = await api(url, { method, body: { motif } });
                if (ok) {
                    if (action === 'masquer') this.annonce.statut = 'masquee';
                    if (action === 'afficher') this.annonce.statut = 'active';
                    if (action === 'supprimer') this.annonce.statut = 'retiree';
                    this.message = data?.message || 'Fait.';
                    return true;
                }
                return data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : 'Action impossible.');
            });
        },
    };
}
</script>
@endpush
