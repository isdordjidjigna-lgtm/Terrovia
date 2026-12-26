<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Mise à jour de la quantité restante (PATCH /api/annonces/{id}/quantite).
 * RG03 : la quantité ne peut jamais être négative.
 */
class UpdateQuantiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantite' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantite.min' => 'La quantité ne peut pas être négative.',
        ];
    }
}
