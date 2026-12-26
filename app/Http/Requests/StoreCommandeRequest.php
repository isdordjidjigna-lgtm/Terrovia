<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la création d'une demande de commande (POST /api/commandes).
 *
 * Les contrôles métier (annonce visible, quantité minimale, stock disponible)
 * sont faits dans le contrôleur car ils dépendent de l'état de l'annonce.
 */
class StoreCommandeRequest extends FormRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'annonce_id.exists' => 'L’annonce sélectionnée n’existe pas.',
            'quantite.gt' => 'La quantité doit être supérieure à zéro.',
        ];
    }
}
