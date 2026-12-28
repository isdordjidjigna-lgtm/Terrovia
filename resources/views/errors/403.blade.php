@extends('layouts.app')
@section('titre', '403 — Terrovia')
@section('contenu')
@include('errors.erreur', ['code' => 403, 'titre' => 'Accès refusé', 'message' => 'Vous n’avez pas les droits nécessaires pour voir cette page.'])
@endsection
