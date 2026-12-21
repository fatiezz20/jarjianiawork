<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransportCircuitRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('jours_json')) {
            $contenu = $this->input('jours_json');
            $this->merge(['jours' => is_string($contenu) && strlen($contenu) < 4000000 ? json_decode($contenu, true) : null]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'enregistrer_prix' => ['sometimes', 'accepted'],
            'brouillon_id' => ['nullable', 'uuid'],
            'revision' => ['nullable', 'integer', 'min:0'],
            'prix_forfait' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,4})?$/D'],
            'jours' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'jours.*' => ['required', 'array:id,date,titre,notes,etapes,prix'],
            'jours.*.id' => ['nullable', 'uuid', 'distinct'],
            'jours.*.date' => ['required', 'date_format:Y-m-d'],
            'jours.*.titre' => ['nullable', 'string', 'max:150'],
            'jours.*.notes' => ['nullable', 'string', 'max:4000'],
            'jours.*.prix' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,4})?$/D'],
            'jours.*.etapes' => ['nullable', 'array', 'list', 'max:60'],
            'jours.*.etapes.*' => ['required', 'array:nom_lieu,description,horaire'],
            'jours.*.etapes.*.nom_lieu' => ['required', 'string', 'max:200'],
            'jours.*.etapes.*.description' => ['nullable', 'string', 'max:2000'],
            'jours.*.etapes.*.horaire' => ['nullable', 'date_format:H:i'],
        ];
    }
}
