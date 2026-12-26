<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de la mise à jour du profil (PUT /api/moi).
 * Le rôle et le statut ne sont jamais modifiables ici.
 * Les champs du profil producteur sont regroupés sous « profil ».
 */
class UpdateProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $utilisateur = $this->user();

        return [
            // Champs du compte utilisateur.
            'nom' => ['sometimes', 'string', 'max:120'],
            'ville' => ['sometimes', 'string', 'max:80'],
            'region' => ['sometimes', 'string', 'max:40'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:20', Rule::unique('utilisateur', 'telephone')->ignore($utilisateur?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('utilisateur', 'email')->ignore($utilisateur?->id)],

            // Champs du profil producteur (appliqués uniquement si role = producteur).
            'profil' => ['sometimes', 'array'],
            'profil.localite' => ['sometimes', 'string', 'max:80'],
            'profil.region' => ['sometimes', 'string', 'max:40'],
            'profil.description' => ['nullable', 'string'],
            'profil.types_produits' => ['nullable', 'string', 'max:255'],
        ];
    }
}
