<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la modification d'une annonce (PUT /api/annonces/{id}).
 * Tous les champs sont facultatifs ; seules les valeurs fournies sont validées.
 */
class UpdateAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'string'],
            'categorie_id' => ['sometimes', 'integer', Rule::exists('categorie', 'id')],
            'quantite' => ['sometimes', 'numeric', 'gt:0'],
            'unite' => ['sometimes', 'string', 'max:20', Rule::in(StoreAnnonceRequest::UNITES)],
            'prix' => ['sometimes', 'numeric', 'gt:0'],
            'quantite_minimale' => ['sometimes', 'numeric', 'min:0'],
            'localite' => ['sometimes', 'string', 'max:80'],
            'region' => ['sometimes', 'string', 'max:40'],
            'date_disponibilite' => ['sometimes', 'date'],
        ];
    }
}
