@extends('layouts.app')

@section('titre', 'Mes annonces — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="mesAnnonces()">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold">Mes annonces</h1>
        <a href="{{ route('annonce.nouvelle') }}" class="px-4 py-2 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce">Publier une récolte</a>
    </div>

    <div x-show="chargement" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="i in 6" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-64 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && annonces.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucune annonce. <a href="{{ route('annonce.nouvelle') }}" class="text-foret hover:underline">Publier une récolte →</a>
    </div>

    <div x-show="!chargement && annonces.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="a in annonces" :key="a.id">
            <div class="bg-white rounded-xl border border-encre/10 overflow-hidden">
                <div class="aspect-[4/3] bg-foret-doux flex items-center justify-center overflow-hidden">
                    <template x-if="a.photo">
                        <img :src="'/storage/' + a.photo" :alt="a.titre" class="w-full h-full object-cover" loading="lazy">
                    </template>
                    <template x-if="!a.photo"><span class="text-4xl" aria-hidden="true">🌾</span></template>
                </div>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-semibold leading-snug line-clamp-2" x-text="a.titre"></h3>
                        <span :class="badgeClass(a.statut)" class="px-2 py-0.5 rounded-full text-xs font-medium border shrink-0" x-text="statutLabel(a.statut)"></span>
                    </div>
                    <p class="text-xs text-gris mt-1" x-text="a.quantite_disponible + ' ' + a.unite + ' · ' + a.prix_unitaire.toLocaleString('fr-FR') + ' FCFA/' + a.unite"></p>

                    {{-- Ajustement quantité --}}
                    <div class="mt-3 flex items-center gap-2">
                        <label class="text-xs text-gris" :for="'qte-' + a.id">Stock</label>
                        <input type="number" :id="'qte-' + a.id" :value="a.quantite_disponible" min="0" step="any"
                               class="w-20 rounded border border-gris/40 px-2 py-1 text-xs"
                               @change="majQuantite(a, $event.target.value)">
                        <button @click="majQuantite(a, document.getElementById('qte-' + a.id).value)" class="text-xs text-foret hover:underline">OK</button>
                    </div>

                    {{-- Photo --}}
                    <div class="mt-2">
                        <input type="file" accept="image/jpeg,image/png" class="hidden" :id="'photo-' + a.id"
                               @change="envoyerPhoto(a, $event)">
                        <label :for="'photo-' + a.id" class="text-xs text-foret hover:underline cursor-pointer">Photo (jpg/png ≤ 2 Mo)</label>
                        <span x-show="a.photoEnvoi" class="text-xs text-gris">Envoi…</span>
                    </div>

                    {{-- Actions --}}
                    <div class="mt-3 flex items-center gap-3 border-t border-encre/10 pt-3">
                        <a :href="'/mes-annonces/' + a.id + '/modifier'" class="text-xs text-foret hover:underline">Modifier</a>
                        <button x-show="a.statut !== 'retiree'" @click="retirer(a)" class="text-xs text-terre hover:underline">Retirer</button>
                        <a :href="'/annonces/' + a.id" class="text-xs text-gris hover:underline">Voir</a>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <x-alerte x-show="message" x-text="message" x-cloak class="mt-6"></x-alerte>
</section>
@endsection

@push('scripts')
<script>
function mesAnnonces() {
    return {
        annonces: [], chargement: true, message: '',
        statutLabel(s) {
            return { active: 'Active', epuisee: 'Épuisée', retiree: 'Retirée', masquee: 'Masquée' }[s] || s;
        },
        badgeClass(s) {
            return { active: 'bg-foret-doux text-foret-fonce border-foret', epuisee: 'bg-sable/60 text-terre border-terre/40', retiree: 'bg-paille/60 text-terre border-terre/60', masquee: 'bg-paille/60 text-terre border-terre/60' }[s] || 'bg-creme text-gris border-gris/40';
        },
        async init() {
            const { ok, data } = await api('/api/mes-annonces?per_page=50');
            if (ok) this.annonces = data?.data || [];
            this.chargement = false;
        },
        async majQuantite(a, valeur) {
            const q = parseFloat(valeur);
            if (isNaN(q) || q < 0) { this.message = 'Quantité invalide.'; return; }
            const { ok, data } = await api('/api/annonces/' + a.id + '/quantite', { method: 'PATCH', body: { quantite: q } });
            if (ok) { a.quantite_disponible = q; a.statut = data?.annonce?.statut || a.statut; this.message = 'Stock mis à jour.'; }
            else { this.message = data?.message || 'Mise à jour impossible.'; }
        },
        async envoyerPhoto(a, event) {
            const fichier = event.target.files[0];
            if (!fichier) return;
            if (fichier.size > 2 * 1024 * 1024) { this.message = 'Image trop lourde (2 Mo maximum).'; event.target.value = ''; return; }
            a.photoEnvoi = true;
            const fd = new FormData();
            fd.append('photo', fichier);
            const { ok, data } = await api('/api/annonces/' + a.id + '/photo', { method: 'POST', body: fd });
            if (ok) { a.photo = data?.annonce?.photo || a.photo; this.message = 'Photo enregistrée.'; }
            else { this.message = data?.message || 'Envoi impossible.'; }
            a.photoEnvoi = false;
            event.target.value = '';
        },
        async retirer(a) {
            if (!confirm('Retirer cette annonce du catalogue ?')) return;
            const { ok, data } = await api('/api/annonces/' + a.id, { method: 'DELETE' });
            if (ok) { a.statut = 'retiree'; this.message = 'Annonce retirée.'; }
            else { this.message = data?.message || 'Action impossible.'; }
        },
    };
}
</script>
@endpush
