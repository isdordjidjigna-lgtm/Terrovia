@extends('layouts.app')

@section('titre', 'Notifications — Terrovia')

@section('contenu')
<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10" x-data="notifications()">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Notifications</h1>
        <x-bouton taille="petite" variante="secondaire" @click="toutLire()" x-bind:disabled="enCours || !aNonLues">Tout marquer comme lu</x-bouton>
    </div>

    <div x-show="chargement" class="space-y-3">
        <template x-for="i in 5" :key="i"><div class="bg-white rounded-xl border border-encre/10 h-16 animate-pulse"></div></template>
    </div>

    <div x-show="!chargement && items.length === 0" class="bg-white rounded-xl border border-encre/10 p-10 text-center text-gris">
        Aucune notification.
    </div>

    <ul x-show="!chargement && items.length > 0" class="space-y-3">
        <template x-for="n in items" :key="n.id">
            <li class="bg-white rounded-xl border p-4 flex items-start gap-3 transition-colors"
                :class="n.lu ? 'border-encre/10' : 'border-foret/50 bg-foret-doux/30'">
                <span x-show="!n.lu" class="mt-2 w-2 h-2 rounded-full bg-terre shrink-0" aria-hidden="true"></span>
                <span x-show="n.lu" class="mt-2 w-2 h-2 shrink-0" aria-hidden="true"></span>
                <div class="flex-1 min-w-0">
                    <p class="text-sm" x-text="n.message"></p>
                    <p class="text-xs text-brume mt-1" x-text="new Date(n.created_at).toLocaleString('fr-FR')"></p>
                </div>
                <button x-show="!n.lu" @click="marquerLue(n)" class="text-xs text-foret hover:underline shrink-0" aria-label="Marquer comme lue">Marquer lue</button>
            </li>
        </template>
    </ul>

    <nav x-show="!chargement && pages > 1" class="flex items-center justify-center gap-1 mt-8">
        <template x-for="p in pagesListe" :key="p">
            <button @click="charger(p)" :class="p === page ? 'bg-foret text-creme' : 'border border-encre/15 hover:border-foret'"
                    class="px-3 py-1.5 rounded-lg text-sm" x-text="p"></button>
        </template>
    </nav>
</section>
@endsection

@push('scripts')
<script>
function notifications() {
    return {
        items: [], page: 1, pages: 1, chargement: true, enCours: false,
        get pagesListe() { return Array.from({ length: this.pages }, (_, i) => i + 1); },
        get aNonLues() { return this.items.some(n => !n.lu); },
        async charger(p = 1) {
            this.chargement = true;
            const { ok, data } = await api('/api/notifications?page=' + p);
            if (ok && data) {
                this.items = data.data || [];
                this.page = data.current_page || 1;
                this.pages = data.last_page || 1;
            }
            this.chargement = false;
        },
        async marquerLue(n) {
            const { ok } = await api('/api/notifications/' + n.id + '/lue', { method: 'PATCH' });
            if (ok) n.lu = true;
        },
        async toutLire() {
            this.enCours = true;
            await api('/api/notifications/tout-lire', { method: 'PATCH' });
            this.items.forEach(n => n.lu = true);
            this.enCours = false;
        },
        init() { this.charger(); },
    };
}
</script>
@endpush
