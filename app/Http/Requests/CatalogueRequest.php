<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation des filtres, recherche et tri du catalogue public
 * (GET /api/annonces). Un tri inconnu est refusé en 422 — jamais injecté
 * dans la requête SQL.
 */
class CatalogueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'categorie_id' => ['nullable', 'integer', Rule::exists('categorie', 'id')],
            'region' => ['nullable', 'string', 'max:40'],
            'localite' => ['nullable', 'string', 'max:80'],
            'prix_min' => ['nullable', 'numeric', 'min:0'],
            'prix_max' => ['nullable', 'numeric', 'min:0'],
            'quantite_min' => ['nullable', 'numeric', 'min:0'],
            'disponible' => ['nullable', Rule::in(['0', '1', 'true', 'false', 0, 1, true, false])],
            'tri' => ['nullable', Rule::in(['date_desc', 'prix_asc', 'prix_desc'])],
        ];
    }

    /** prix_max doit être ≥ prix_min quand les deux sont fournis. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->filled('prix_min') && $this->filled('prix_max')
                && (float) $this->input('prix_max') < (float) $this->input('prix_min')) {
                $v->errors()->add('prix_max', 'Le prix maximum doit être supérieur ou égal au prix minimum.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'tri.in' => 'Tri invalide. Valeurs acceptées : date_desc, prix_asc, prix_desc.',
            'prix_max.gte' => 'Le prix maximum doit être supérieur ou égal au prix minimum.',
        ];
    }
}
