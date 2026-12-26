<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la publication d'un besoin d'achat (POST /api/besoins).
 *
 * La table `besoin` du script SQL prévoit categorie_id, date_souhaitee
 * (date souhaitée de livraison) et date_expiration (date limite de réponse).
 */
class StoreBesoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'produit' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'categorie_id' => ['required', 'integer', Rule::exists('categorie', 'id')],
            'quantite' => ['required', 'numeric', 'gt:0'],
            'unite' => ['required', 'string', 'max:20', Rule::in(\App\Http\Requests\StoreAnnonceRequest::UNITES)],
            'lieu_livraison' => ['required', 'string', 'max:120'],
            'date_souhaitee' => ['nullable', 'date'],
            'date_expiration' => ['required', 'date', 'after:today'],
            'budget_indicatif' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_expiration.after' => 'La date limite doit être dans le futur.',
            'quantite.gt' => 'La quantité doit être supérieure à zéro.',
            'unite.in' => 'Unité invalide.',
            'categorie_id.exists' => 'La catégorie sélectionnée n’existe pas.',
        ];
    }
}
