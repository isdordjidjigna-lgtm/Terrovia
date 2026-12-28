@extends('layouts.app')
@section('titre', '419 — Terrovia')
@section('contenu')
@include('errors.erreur', ['code' => 419, 'titre' => 'Session expirée', 'message' => 'Votre session a expiré. Rechargez la page pour continuer.'])
@endsection
