@extends('layouts.app')

@section('titre', 'Mon profil — Terrovia')

@section('contenu')
<section class="max-w-3xl mx-auto px-4 py-10" x-data="profil()">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold">Mon profil</h1>
            <p class="text-gris text-sm mt-1" x-text="user ? user.role + ' · ' + user.nom : ''"></p>
        </div>
        <form method="POST" action="{{ route('deconnexion') }}">
            @csrf
            <x-bouton type="submit" variante="secondaire" taille="petite">Déconnexion</x-bouton>
        </form>
    </div>

    <div x-show="chargement" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">Chargement…</div>

    <div x-show="!chargement" class="space-y-6">
        <x-alerte x-show="message" x-text="message" x-cloak class="hidden"></x-alerte>

        <form @submit.prevent="enregistrer()" class="bg-white rounded-xl border border-encre/10 p-6 space-y-4">
            <h2 class="font-bold text-lg">Informations du compte</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nom</label>
                    <input x-model="form.nom" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Téléphone</label>
                    <input x-model="form.telephone" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">E-mail</label>
                    <input type="email" x-model="form.email" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Ville</label>
                    <input x-model="form.ville" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Région</label>
                    <select x-model="form.region" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                        @foreach(['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'] as $region)
                            <option value="{{ $region }}">{{ $region }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Adresse</label>
                    <input x-model="form.adresse" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                </div>
            </div>

            {{-- Champs producteur --}}
            <div x-show="user && user.role === 'producteur'" x-cloak class="border-t border-encre/10 pt-4 space-y-4">
                <h3 class="font-semibold">Profil producteur</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Localité</label>
                        <input x-model="form.profil.localite" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Région (profil)</label>
                        <input x-model="form.profil.region" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1">Types de produits</label>
                        <input x-model="form.profil.types_produits" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium mb-1">Description</label>
                        <textarea x-model="form.profil.description" rows="3" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm"></textarea>
                    </div>
                </div>
            </div>

            <div x-show="erreur" x-text="erreur" class="text-sm text-terre font-medium"></div>
            <x-bouton type="submit" x-bind:disabled="enregistrement">Enregistrer</x-bouton>
        </form>

        {{-- Raccourcis selon le rôle --}}
        <div class="bg-white rounded-xl border border-encre/10 p-6">
            <h2 class="font-bold text-lg mb-3">Mon activité</h2>
            <ul class="space-y-2 text-sm">
                <li><a href="{{ route('catalogue') }}" class="text-foret hover:underline">→ Parcourir le catalogue</a></li>
                @if(auth()->user()->role === 'acheteur')
                    <li><a href="{{ url('/api/acheteur/commandes') }}" class="text-foret hover:underline">→ Mes commandes (API)</a></li>
                    <li><a href="{{ url('/api/acheteur/besoins') }}" class="text-foret hover:underline">→ Mes besoins (API)</a></li>
                @endif
                @if(auth()->user()->role === 'producteur')
                    <li><a href="{{ url('/api/producteur/commandes') }}" class="text-foret hover:underline">→ Commandes reçues (API)</a></li>
                    <li><a href="{{ url('/api/producteur/statistiques') }}" class="text-foret hover:underline">→ Mes statistiques (API)</a></li>
                @endif
            </ul>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function profil() {
    return {
        user: null, chargement: true, enregistrement: false,
        message: '', erreur: '',
        form: { nom: '', telephone: '', email: '', ville: '', region: '', adresse: '', profil: { localite: '', region: '', types_produits: '', description: '' } },

        async init() {
            const { ok, data } = await api('/api/moi');
            if (ok && data && data.utilisateur) {
                this.user = data.utilisateur;
                const u = data.utilisateur;
                this.form = {
                    nom: u.nom || '', telephone: u.telephone || '', email: u.email || '',
                    ville: u.ville || '', region: u.region || '', adresse: u.adresse || '',
                    profil: {
                        localite: u.profil_producteur?.localite || '',
                        region: u.profil_producteur?.region || '',
                        types_produits: u.profil_producteur?.types_produits || '',
                        description: u.profil_producteur?.description || '',
                    },
                };
            }
            this.chargement = false;
        },

        async enregistrer() {
            this.enregistrement = true; this.erreur = ''; this.message = '';
            const corps = { ...this.form };
            if (this.user.role !== 'producteur') delete corps.profil;
            const { ok, status, data } = await api('/api/moi', { method: 'PUT', body: corps });
            if (ok) {
                this.message = 'Profil mis à jour.';
                if (data?.utilisateur) this.user = data.utilisateur;
            } else if (status === 419) {
                location.reload();
            } else {
                this.erreur = data?.message || 'Erreur lors de l’enregistrement.';
            }
            this.enregistrement = false;
        },
    };
}
</script>
@endpush
