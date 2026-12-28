@extends('layouts.app')

@section('titre', "Inscription — Terrovia")

@section('contenu')
<section class="max-w-2xl mx-auto px-4 py-16">
    <div class="bg-white rounded-xl border border-encre/10 p-8">
        <h1 class="text-2xl font-bold mb-2">Créer un compte</h1>
        <p class="text-gris text-sm mb-6">Rejoignez Terrovia en quelques minutes.</p>

        <form method="POST" action="{{ route('inscription') }}" class="space-y-4" x-data="{ role: '{{ old('role', '') }}' }">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-champ label="Nom complet" name="nom" :requis="true" :erreur="$errors->first('nom')" />
                <div>
                    <label class="block text-sm font-medium mb-1">Je suis <span class="text-terre">*</span></label>
                    <select name="role" x-model="role" class="w-full rounded-lg border px-4 py-2.5 text-sm bg-white {{ $errors->first('role') ? 'border-terre' : 'border-gris/40' }}">
                        <option value="">Choisir…</option>
                        <option value="acheteur" @selected(old('role') === 'acheteur')>Acheteur</option>
                        <option value="producteur" @selected(old('role') === 'producteur')>Producteur</option>
                    </select>
                    @error('role')<p class="mt-1 text-xs text-terre font-medium">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-champ label="Téléphone" name="telephone" :erreur="$errors->first('telephone')" placeholder="+228 …" />
                    <x-champ label="E-mail" name="email" type="email" :erreur="$errors->first('email')" />
                </div>

                <div x-show="role === 'acheteur'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Type d'acheteur <span class="text-terre">*</span></label>
                        <select name="type_acheteur" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                            <option value="">Choisir…</option>
                            @foreach(['particulier' => 'Particulier', 'restaurant' => 'Restaurant', 'grossiste' => 'Grossiste', 'cooperative' => 'Coopérative'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('type_acheteur') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type_acheteur')<p class="mt-1 text-xs text-terre font-medium">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-champ label="Ville" name="ville" :requis="true" :erreur="$errors->first('ville')" />
                    <div>
                        <label class="block text-sm font-medium mb-1">Région <span class="text-terre">*</span></label>
                        <select name="region" class="w-full rounded-lg border border-gris/40 px-4 py-2.5 text-sm bg-white">
                            <option value="">Choisir…</option>
                            @foreach(['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'] as $region)
                                <option value="{{ $region }}" @selected(old('region') === $region)>{{ $region }}</option>
                            @endforeach
                        </select>
                        @error('region')<p class="mt-1 text-xs text-terre font-medium">{{ $message }}</p>@enderror
                    </div>
                    <x-champ label="Adresse" name="adresse" :erreur="$errors->first('adresse')" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-champ label="Mot de passe" name="mot_de_passe" type="password" :requis="true"
                             :erreur="$errors->first('mot_de_passe')" aide="8 caractères minimum." />
                    <x-champ label="Confirmer" name="mot_de_passe_confirmation" type="password" :requis="true"
                             :erreur="$errors->first('mot_de_passe_confirmation')" />
                </div>
            </div>

            <x-bouton type="submit" class="w-full">Créer mon compte</x-bouton>
        </form>

        <p class="mt-6 text-sm text-center text-gris">
            Déjà inscrit ?
            <a href="{{ route('connexion') }}" class="text-foret font-medium hover:underline">Se connecter</a>
        </p>
    </div>
</section>
@endsection
