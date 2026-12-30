<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titre', 'Terrovia — Marketplace agricole')</title>
    <meta name="description" content="Terrovia, la marketplace agricole du Togo : achetez et vendez des produits agricoles en toute confiance.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <header class="bg-encre text-creme">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="{ menuOuvert: false }">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('accueil') }}" class="flex items-center gap-2 text-xl font-bold tracking-tight">
                    <span class="inline-block w-3 h-3 rounded-full bg-foret"></span>
                    Terrovia
                </a>

                {{-- Navigation bureau --}}
                <div class="hidden md:flex items-center gap-6 text-sm" x-data="notificationsBadge()">
                    <a href="{{ route('catalogue') }}" class="hover:text-paille transition-colors">Catalogue</a>
                    @auth
                        @if(auth()->user()->role === 'acheteur')
                            <a href="{{ route('espace.acheteur') }}" class="hover:text-paille transition-colors">Mon espace</a>
                            <a href="{{ route('mes-commandes') }}" class="hover:text-paille transition-colors">Commandes</a>
                            <a href="{{ route('mes-besoins') }}" class="hover:text-paille transition-colors">Besoins</a>
                        @elseif(auth()->user()->role === 'producteur')
                            <a href="{{ route('espace.producteur') }}" class="hover:text-paille transition-colors">Mon espace</a>
                            <a href="{{ route('mes-annonces') }}" class="hover:text-paille transition-colors">Mes annonces</a>
                            <a href="{{ route('demandes') }}" class="hover:text-paille transition-colors">Demandes</a>
                            <a href="{{ route('besoins-achat') }}" class="hover:text-paille transition-colors">Besoins</a>
                        @elseif(auth()->user()->role === 'admin')
                            <a href="{{ route('admin.tableau-de-bord') }}" class="hover:text-paille transition-colors">Administration</a>
                            <a href="{{ route('admin.utilisateurs') }}" class="hover:text-paille transition-colors">Utilisateurs</a>
                            <a href="{{ route('admin.annonces') }}" class="hover:text-paille transition-colors">Annonces</a>
                            <a href="{{ route('admin.moderation') }}" class="hover:text-paille transition-colors">Modération</a>
                            <a href="{{ route('admin.commandes') }}" class="hover:text-paille transition-colors">Commandes</a>
                            <a href="{{ route('admin.journal') }}" class="hover:text-paille transition-colors">Journal</a>
                            <a href="{{ route('admin.stocks') }}" class="hover:text-paille transition-colors">Stocks</a>
                        @endif
                        <a href="{{ route('notifications') }}" class="relative hover:text-paille transition-colors">
                            Notifications
                            <span x-show="nonLues > 0" x-text="nonLues" x-cloak
                                  class="absolute -top-2 -right-4 min-w-5 h-5 px-1 rounded-full bg-terre text-creme text-[10px] font-bold flex items-center justify-center"></span>
                        </a>
                        <a href="{{ route('profil') }}" class="hover:text-paille transition-colors">Mon profil</a>
                        <form method="POST" action="{{ route('deconnexion') }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-lg bg-foret hover:bg-foret-fonce transition-colors text-sm font-medium">
                                Déconnexion
                            </button>
                        </form>
                    @else
                        <a href="{{ route('connexion') }}" class="hover:text-paille transition-colors">Connexion</a>
                        <a href="{{ route('inscription') }}" class="px-4 py-2 rounded-lg bg-foret hover:bg-foret-fonce transition-colors text-sm font-medium">
                            S'inscrire
                        </a>
                    @endauth
                </div>

                {{-- Bouton menu mobile --}}
                <button type="button" class="md:hidden p-2" aria-label="Menu"
                        @click="menuOuvert = !menuOuvert" :aria-expanded="menuOuvert">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path x-show="!menuOuvert" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="menuOuvert" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Menu mobile --}}
            <div x-show="menuOuvert" x-cloak class="md:hidden pb-4 space-y-1 text-sm border-t border-creme/10 pt-3">
                <a href="{{ route('catalogue') }}" class="block py-2 hover:text-paille">Catalogue</a>
                @auth
                    @if(auth()->user()->role === 'acheteur')
                        <a href="{{ route('espace.acheteur') }}" class="block py-2 hover:text-paille">Mon espace</a>
                        <a href="{{ route('mes-commandes') }}" class="block py-2 hover:text-paille">Commandes</a>
                        <a href="{{ route('mes-besoins') }}" class="block py-2 hover:text-paille">Besoins</a>
                    @elseif(auth()->user()->role === 'producteur')
                        <a href="{{ route('espace.producteur') }}" class="block py-2 hover:text-paille">Mon espace</a>
                        <a href="{{ route('mes-annonces') }}" class="block py-2 hover:text-paille">Mes annonces</a>
                        <a href="{{ route('demandes') }}" class="block py-2 hover:text-paille">Demandes</a>
                        <a href="{{ route('besoins-achat') }}" class="block py-2 hover:text-paille">Besoins</a>
                    @elseif(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.tableau-de-bord') }}" class="block py-2 hover:text-paille">Administration</a>
                        <a href="{{ route('admin.utilisateurs') }}" class="block py-2 hover:text-paille">Utilisateurs</a>
                        <a href="{{ route('admin.annonces') }}" class="block py-2 hover:text-paille">Annonces</a>
                        <a href="{{ route('admin.moderation') }}" class="block py-2 hover:text-paille">Modération</a>
                        <a href="{{ route('admin.commandes') }}" class="block py-2 hover:text-paille">Commandes</a>
                        <a href="{{ route('admin.journal') }}" class="block py-2 hover:text-paille">Journal</a>
                        <a href="{{ route('admin.stocks') }}" class="block py-2 hover:text-paille">Stocks</a>
                    @endif
                    <a href="{{ route('notifications') }}" class="block py-2 hover:text-paille">Notifications</a>
                    <a href="{{ route('profil') }}" class="block py-2 hover:text-paille">Mon profil</a>
                    <form method="POST" action="{{ route('deconnexion') }}">
                        @csrf
                        <button type="submit" class="block w-full text-left py-2 hover:text-paille">Déconnexion</button>
                    </form>
                @else
                    <a href="{{ route('connexion') }}" class="block py-2 hover:text-paille">Connexion</a>
                    <a href="{{ route('inscription') }}" class="block py-2 text-paille font-medium">S'inscrire</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="flex-1">
        @yield('contenu')
    </main>

    <footer class="bg-encre text-creme mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-sm">
                <div>
                    <p class="font-bold text-lg mb-2">Terrovia</p>
                    <p class="text-creme/70">La marketplace agricole du Togo. Produits frais, circuits courts, confiance.</p>
                </div>
                <div>
                    <p class="font-semibold mb-2">Navigation</p>
                    <ul class="space-y-1 text-creme/70">
                        <li><a href="{{ route('catalogue') }}" class="hover:text-paille">Catalogue</a></li>
                        <li><a href="{{ route('inscription') }}" class="hover:text-paille">Créer un compte</a></li>
                    </ul>
                </div>
                <div>
                    <p class="font-semibold mb-2">Légal</p>
                    <ul class="space-y-1 text-creme/70">
                        <li>Conditions d'utilisation</li>
                        <li>Confidentialité</li>
                    </ul>
                </div>
            </div>
            <p class="border-t border-creme/10 mt-8 pt-6 text-center text-creme/50 text-xs">
                © {{ date('Y') }} Terrovia — Fait avec soin au Togo.
            </p>
        </div>
    </footer>

    @stack('scripts')
    <script>
    // Pastille du nombre de notifications non lues (API stateful).
    function notificationsBadge() {
        return {
            nonLues: 0,
            async init() {
                const { ok, data } = await api('/api/notifications');
                if (ok && data && data.data) {
                    this.nonLues = data.data.filter(n => !n.lu).length;
                }
            },
        };
    }
    </script>
</body>
</html>
