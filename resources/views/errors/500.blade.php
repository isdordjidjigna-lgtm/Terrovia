@extends('layouts.app')
@section('titre', '500 — Terrovia')
@section('contenu')
@include('errors.erreur', ['code' => 500, 'titre' => 'Erreur serveur', 'message' => 'Une erreur est survenue. Réessayez dans un instant.'])
@endsection
