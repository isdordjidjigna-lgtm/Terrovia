<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la publication d'une annonce (POST /api/annonces).
 *
 * Les noms de champs suivent le cahier des charges ; le contrôleur les
 * convertit vers les colonnes de la table `annonce` (quantite →
 * quantite_disponible, prix → prix_unitaire, quantite_minimale → quantite_min).
 */
class StoreAnnonceRequest extends FormRequest
{
    /** Unités de mesure acceptées (pratiques locales, ENF-08). */
    public const UNITES = ['kg', 'g', 'sac', 'panier', 'caisse', 'litre', 'bidon', 'botte', 'regime', 'unite'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'categorie_id' => ['required', 'integer', Rule::exists('categorie', 'id')],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'unite' => ['required', 'string', 'max:20', Rule::in(self::UNITES)],
            // prix > 0 : la contrainte CHECK du script SQL l'exige (> 0).
            'prix' => ['required', 'numeric', 'gt:0'],
            'quantite_minimale' => ['nullable', 'numeric', 'min:0'],
            'localite' => ['required', 'string', 'max:80'],
            'region' => ['required', 'string', 'max:40'],
            'date_disponibilite' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantite.gt' => 'La quantité doit être supérieure à zéro.',
            'prix.gt' => 'Le prix doit être supérieur à zéro.',
            'unite.in' => 'Unité invalide. Valeurs acceptées : '.implode(', ', self::UNITES).'.',
            'categorie_id.exists' => 'La catégorie sélectionnée n’existe pas.',
        ];
    }
}
