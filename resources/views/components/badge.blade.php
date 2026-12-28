@props(['statut'])

@php
    $styles = match($statut) {
        'active', 'terminee', 'acceptee', 'retenue', 'traite', 'actif' => 'bg-foret-doux text-foret-fonce border-foret',
        'en_attente', 'en_cours', 'ouvert' => 'bg-paille text-terre border-terre',
        'refusee', 'annulee', 'annule', 'expire', 'rejete', 'suspendu', 'masque' => 'bg-paille/60 text-terre border-terre/60',
        'epuisee', 'pourvu', 'non_retenue', 'retiree' => 'bg-sable/60 text-terre border-terre/40',
        default => 'bg-creme text-gris border-gris/40',
    };
    $labels = [
        'en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'terminee' => 'Terminée',
        'refusee' => 'Refusée', 'annulee' => 'Annulée', 'active' => 'Active',
        'epuisee' => 'Épuisée', 'retiree' => 'Retirée', 'ouvert' => 'Ouvert',
        'pourvu' => 'Pourvu', 'expire' => 'Expiré', 'annule' => 'Annulé',
        'retenue' => 'Retenue', 'non_retenue' => 'Non retenue', 'en_cours' => 'En cours',
        'traite' => 'Traité', 'rejete' => 'Rejeté', 'actif' => 'Actif', 'suspendu' => 'Suspendu',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border '.$styles]) }}>
    {{ $labels[$statut] ?? ucfirst(str_replace('_', ' ', $statut)) }}
</span>
