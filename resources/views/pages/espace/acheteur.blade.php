@extends('layouts.app')

@section('titre', 'Mon espace — Terrovia')

@section('contenu')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="espaceAcheteur()">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold">Bonjour {{ auth()->user()->nom }}</h1>
            <p class="text-gris text-sm mt-1">Votre espace acheteur</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('mes-commandes') }}" class="px-4 py-2 rounded-lg bg-foret text-creme text-sm font-medium hover:bg-foret-fonce">Mes commandes</a>
            <a href="{{ route('mes-besoins') }}" class="px-4 py-2 rounded-lg border border-encre/20 text-sm font-medium hover:border-foret hover:text-foret">Publier un besoin</a>
        </div>
    </div>

    {{-- Cartes résumé --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-10">
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Commandes en cours</p>
            <p class="text-3xl font-bold text-foret mt-1" x-text="commandesEnCours">—</p>
            <a href="{{ route('mes-commandes') }}" class="text-xs text-foret hover:underline">Voir tout →</a>
        </div>
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Besoins ouverts</p>
            <p class="text-3xl font-bold text-foret mt-1" x-text="besoinsOuverts">—</p>
            <a href="{{ route('mes-besoins') }}" class="text-xs text-foret hover:underline">Voir tout →</a>
        </div>
        <div class="bg-white rounded-xl border border-encre/10 p-5">
            <p class="text-sm text-gris">Notifications non lues</p>
            <p class="text-3xl font-bold text-foret mt-1" x-text="notificationsNonLues">—</p>
            <a href="{{ route('notifications') }}" class="text-xs text-foret hover:underline">Voir tout →</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Dernières commandes --}}
        <div>
            <h2 class="font-bold text-lg mb-4">Commandes récentes</h2>
            <div x-show="chargement" class="space-y-3">
                <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-20 animate-pulse"></div></template>
            </div>
            <div x-show="!chargement && commandes.length === 0" class="bg-white rounded-xl border border-encre/10 p-6 text-center text-gris text-sm">
                Aucune commande pour le moment.
            </div>
            <ul x-show="!chargement && commandes.length > 0" class="space-y-3">
                <template x-for="c in commandes" :key="c.id">
                    <li>
                        <a :href="'/commandes/' + c.id" class="block bg-white rounded-xl border border-encre/10 p-4 hover:border-foret/50 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-medium truncate" x-text="c.reference"></p>
                                    <p class="text-xs text-gris" x-text="c.annonce ? c.annonce.titre : ''"></p>
                                </div>
                                <span :class="badgeClass(c.statut)" class="px-2.5 py-0.5 rounded-full text-xs font-medium border whitespace-nowrap" x-text="badgeLabel(c.statut)"></span>
                            </div>
                        </a>
                    </li>
                </template>
            </ul>
        </div>

        {{-- Notifications récentes --}}
        <div>
            <h2 class="font-bold text-lg mb-4">Notifications récentes</h2>
            <div x-show="chargement" class="space-y-3">
                <template x-for="i in 3" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-16 animate-pulse"></div></template>
            </div>
            <div x-show="!chargement && notifications.length === 0" class="bg-white rounded-xl border border-encre/10 p-6 text-center text-gris text-sm">
                Aucune notification.
            </div>
            <ul x-show="!chargement && notifications.length > 0" class="space-y-3">
                <template x-for="n in notifications" :key="n.id">
                    <li class="bg-white rounded-xl border p-4 text-sm" :class="n.lu ? 'border-encre/10' : 'border-foret/50 bg-foret-doux/40'">
                        <div class="flex items-start gap-3">
                            <span x-show="!n.lu" class="mt-1.5 w-2 h-2 rounded-full bg-terre shrink-0"></span>
                            <div>
                                <p x-text="n.message"></p>
                                <p class="text-xs text-brume mt-1" x-text="new Date(n.created_at).toLocaleDateString('fr-FR')"></p>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function espaceAcheteur() {
    return {
        commandes: [], besoins: [], notifications: [],
        commandesEnCours: '…', besoinsOuverts: '…', notificationsNonLues: '…',
        chargement: true,

        badgeClass(s) {
            return {
                en_attente: 'bg-paille text-terre border-terre',
                acceptee: 'bg-foret-doux text-foret-fonce border-foret',
                terminee: 'bg-foret-doux text-foret-fonce border-foret',
                refusee: 'bg-paille/60 text-terre border-terre/60',
                annulee: 'bg-paille/60 text-terre border-terre/60',
            }[s] || 'bg-creme text-gris border-gris/40';
        },
        badgeLabel(s) {
            return { en_attente: 'En attente', acceptee: 'Acceptée', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée' }[s] || s;
        },

        async init() {
            const [cmd, bes, notifs] = await Promise.all([
                api('/api/acheteur/commandes?per_page=5'),
                api('/api/acheteur/besoins?statut=ouvert&per_page=5'),
                api('/api/notifications?per_page=5'),
            ]);
            if (cmd.ok) {
                this.commandes = cmd.data?.data || [];
                this.commandesEnCours = (cmd.data?.data || []).filter(c => ['en_attente','acceptee'].includes(c.statut)).length;
            }
            if (bes.ok) {
                this.besoins = bes.data?.data || [];
                this.besoinsOuverts = bes.data?.total ?? this.besoins.length;
            }
            if (notifs.ok) {
                this.notifications = notifs.data?.data || [];
                this.notificationsNonLues = this.notifications.filter(n => !n.lu).length;
            }
            this.chargement = false;
        },
    };
}
</script>
@endpush
