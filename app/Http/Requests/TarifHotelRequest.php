<?php

namespace App\Http\Requests;

use App\Models\TarifHotel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TarifHotelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $devise = $this->input('devise');

        if (is_string($devise)) {
            $this->merge(['devise' => strtoupper($devise)]);
        }

        foreach ([...array_keys(TarifHotel::CHAMBRES), ...array_keys(TarifHotel::TARIFS_ENFANTS), 'taxe'] as $champ) {
            $montant = $this->input($champ);

            if (is_string($montant)) {
                $this->merge([$champ => str_replace(',', '.', $montant)]);
            }
        }
    }

    public function rules(): array
    {
        $prix = ['numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];
        $rules = [
            'saison' => ['required', Rule::in(array_keys(TarifHotel::SAISONS))],
            'date_debut' => ['required', 'date_format:Y-m-d'],
            'date_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'nombre_nuits' => ['required', 'integer', 'between:1,65535'],
            'devise' => ['required', 'string', 'size:3', 'alpha:ascii'],
            'taxe' => ['nullable', ...$prix],
            'unite_taxe' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:16000'],
        ];

        foreach (array_keys(TarifHotel::CHAMBRES) as $champ) {
            $rules[$champ] = ['required', ...$prix];
        }

        foreach (array_keys(TarifHotel::TARIFS_ENFANTS) as $champ) {
            $rules[$champ] = ['nullable', ...$prix];
        }

        if ($this->route('tarif') !== null) {
            return $rules;
        }

        $rules['voyage_id'] = ['bail', 'required', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()];
        $rules['hotel_mode'] = ['required', Rule::in(['existant', 'nouveau'])];

        if ($this->input('hotel_mode') === 'nouveau') {
            $hotelFields = HotelRequest::hotelFields();
            $rules['hotel'] = ['required', 'array:'.implode(',', array_keys($hotelFields))];

            foreach ($hotelFields as $champ => $validations) {
                $rules['hotel.'.$champ] = $validations;
            }
        } else {
            $rules['hotel_id'] = ['bail', 'required', 'uuid', Rule::exists('hotels', 'id')->withoutTrashed()];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'voyage_id.required' => 'Sélectionnez un voyage.',
            'voyage_id.exists' => 'Ce voyage est indisponible.',
            'hotel_id.required' => 'Sélectionnez un hôtel existant ou créez-en un.',
            'hotel_id.exists' => 'Cet hôtel est indisponible.',
            'hotel.nom.required' => 'Renseignez le nom de l’hôtel.',
            'hotel.ville.required' => 'Renseignez la ville.',
            'hotel.google_maps_url.url' => 'Saisissez un lien de localisation valide en HTTP ou HTTPS.',
            'date_debut.required' => 'Renseignez la date de début.',
            'date_fin.required' => 'Renseignez la date de fin.',
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'nombre_nuits.between' => 'Le nombre de nuits doit être compris entre 1 et 65 535.',
            'devise.size' => 'Utilisez un code devise à trois lettres, par exemple EUR.',
            'decimal' => 'Saisissez un montant avec deux décimales au maximum.',
            'min.numeric' => 'Saisissez un montant positif ou égal à zéro.',
        ];
    }
}
