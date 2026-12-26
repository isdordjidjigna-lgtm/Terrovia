<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une proposition de produit sur un besoin (POST /api/besoins/{id}/propositions).
 */
class StorePropositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'annonce_id' => ['required', 'integer', Rule::exists('annonce', 'id')],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'prix_unitaire' => ['required', 'numeric', 'gt:0'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'annonce_id.exists' => 'L’annonce sélectionnée n’existe pas.',
            'quantite.gt' => 'La quantité doit être supérieure à zéro.',
            'prix_unitaire.gt' => 'Le prix doit être supérieur à zéro.',
        ];
    }
}
