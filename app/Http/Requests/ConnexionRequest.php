<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de la connexion (POST /api/connexion).
 * L'identifiant peut être un numéro de téléphone ou une adresse e-mail.
 */
class ConnexionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifiant' => ['required', 'string'],
            'mot_de_passe' => ['required', 'string'],
        ];
    }
}
