@extends('layouts.app')

@section('titre', 'Connexion — Terrovia')

@section('contenu')
<section class="max-w-md mx-auto px-4 py-16">
    <div class="bg-white rounded-xl border border-encre/10 p-8">
        <h1 class="text-2xl font-bold mb-2">Connexion</h1>
        <p class="text-gris text-sm mb-6">Accédez à votre espace acheteur ou producteur.</p>

        @if($errors->any())
            <x-alerte type="erreur" class="mb-4">{{ $errors->first() }}</x-alerte>
        @endif

        <form method="POST" action="{{ route('connexion') }}" class="space-y-4">
            @csrf
            <x-champ label="Téléphone ou e-mail" name="identifiant" type="text" :requis="true"
                     :erreur="$errors->first('identifiant')"
                     placeholder="Ex : +228 90 00 00 00 ou vous@exemple.com" />
            <x-champ label="Mot de passe" name="mot_de_passe" type="password" :requis="true"
                     :erreur="$errors->first('mot_de_passe')" />
            <x-bouton type="submit" class="w-full">Se connecter</x-bouton>
        </form>

        <p class="mt-6 text-sm text-center text-gris">
            Pas encore de compte ?
            <a href="{{ route('inscription') }}" class="text-foret font-medium hover:underline">Créer un compte</a>
        </p>
    </div>
</section>
@endsection
