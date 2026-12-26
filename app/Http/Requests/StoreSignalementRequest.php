<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un signalement (EF-32) : exactement une cible —
 * une annonce OU un compte (CHECK XOR du script SQL).
 */
class StoreSignalementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'annonce_id' => ['nullable', 'integer', Rule::exists('annonce', 'id')],
            'compte_vise_id' => ['nullable', 'integer', Rule::exists('utilisateur', 'id')],
            'motif' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        // Exactement une cible : jamais les deux, jamais aucune (CHECK du script).
        $validator->after(function ($v) {
            $annonce = $this->input('annonce_id');
            $compte = $this->input('compte_vise_id');
            if (($annonce && $compte) || (! $annonce && ! $compte)) {
                $v->errors()->add('cible', 'Un signalement doit viser exactement une annonce ou un compte.');
            }
        });
    }
}
