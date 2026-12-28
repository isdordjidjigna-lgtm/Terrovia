@extends('layouts.app')
@section('titre', '404 — Terrovia')
@section('contenu')
@include('errors.erreur', ['code' => 404, 'titre' => 'Page introuvable', 'message' => 'La page que vous cherchez n’existe pas ou a été déplacée.'])
@endsection
