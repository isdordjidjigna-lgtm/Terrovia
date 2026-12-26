<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de l'inscription (POST /api/inscription).
 * Le rôle « admin » n'est jamais accepté ici (création réservée au seed).
 */
class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:120'],
            // Téléphone OU e-mail obligatoire (au moins l'un des deux).
            'telephone' => ['required_without:email', 'nullable', 'string', 'max:20', Rule::unique('utilisateur', 'telephone')],
            'email' => ['required_without:telephone', 'nullable', 'email', 'max:150', Rule::unique('utilisateur', 'email')],
            'mot_de_passe' => [
                'required', 'string', 'min:8', 'confirmed',
                // Refuse les mots de passe courants (politique de mot de passe).
                Rule::notIn(\App\Providers\AppServiceProvider::MOTS_DE_PASSE_COURANTS),
            ],
            'role' => ['required', Rule::in(['producteur', 'acheteur'])],
            'type_acheteur' => ['nullable', 'required_if:role,acheteur', 'prohibited_if:role,producteur', Rule::in(['particulier', 'restaurant', 'grossiste', 'cooperative'])],
            'ville' => ['required', 'string', 'max:80'],
            'region' => ['required', 'string', 'max:40'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Seuls les rôles « producteur » et « acheteur » sont autorisés à l’inscription.',
            'type_acheteur.required' => 'Le type d’acheteur est obligatoire pour un compte acheteur.',
            'mot_de_passe.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'mot_de_passe.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ];
    }
}
