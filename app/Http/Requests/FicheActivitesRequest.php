<?php

namespace App\Http\Requests;

use App\Models\FicheActivites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FicheActivitesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $entrees = $this->input('entrees');

        if (! is_array($entrees)) {
            return;
        }

        foreach ($entrees as $index => $entree) {
            if (! is_array($entree)) {
                continue;
            }

            if (array_filter($entree, fn (mixed $valeur): bool => $valeur !== null && $valeur !== '') === []) {
                unset($entrees[$index]);

                continue;
            }

            foreach (['prix_initial', 'prix_final'] as $champ) {
                if (is_string($entree[$champ] ?? null)) {
                    $entrees[$index][$champ] = str_replace(',', '.', $entree[$champ]);
                }
            }
        }

        $this->merge(['entrees' => $entrees]);
    }

    public function rules(): array
    {
        $voyageId = $this->input('voyage_id');
        $prix = ['nullable', 'regex:/\A\d{1,8}(?:\.\d{1,2})?\z/'];

        return [
            'voyage_id' => ['bail', 'required', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'groupe_id' => ['bail', 'required', 'uuid', Rule::exists('groupes', 'id')->withoutTrashed()
                ->where('voyage_id', is_string($voyageId) ? $voyageId : '')],
            'pays' => ['required', 'string', 'max:120'],
            'categorie' => ['required', 'string', Rule::in(array_keys(FicheActivites::CATEGORIES))],
            'nombre_personnes' => ['required', 'integer', 'between:1,'.FicheActivites::MAX_PERSONNES],
            'devise' => ['required', 'string', Rule::in(FicheActivites::DEVISES)],
            'entrees' => ['required', 'array', 'min:1', 'max:'.FicheActivites::MAX_ENTREES],
            'entrees.*' => ['required', 'array:nom,prix_initial,prix_final'],
            'entrees.*.nom' => ['required', 'string', 'max:255'],
            'entrees.*.prix_initial' => $prix,
            'entrees.*.prix_final' => $prix,
        ];
    }

    public function messages(): array
    {
        return [
            'voyage_id.exists' => 'Ce voyage est indisponible.',
            'groupe_id.exists' => 'Sélectionnez un groupe de ce voyage.',
            'required' => 'Renseignez le champ :attribute.',
            'entrees.required' => 'Ajoutez au moins une entrée ou activité.',
            'entrees.*.nom.required' => 'Renseignez le nom de l’activité à la ligne :position.',
            'regex' => 'Saisissez un :attribute positif ou nul, avec deux décimales au maximum.',
            'nombre_personnes.between' => 'Le nombre de personnes doit être compris entre 1 et :max.',
            'categorie.in' => 'Sélectionnez une catégorie dans la liste.',
            'devise.in' => 'Sélectionnez une devise dans la liste.',
        ];
    }

    public function attributes(): array
    {
        return [
            'voyage_id' => 'voyage',
            'groupe_id' => 'groupe',
            'categorie' => 'catégorie',
            'nombre_personnes' => 'nombre de personnes',
            'entrees.*.prix_initial' => 'prix initial',
            'entrees.*.prix_final' => 'prix final',
        ];
    }
}
