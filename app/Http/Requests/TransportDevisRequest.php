<?php

namespace App\Http\Requests;

use App\Models\Transport;
use App\Models\TransportLienPartage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransportDevisRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        if ($this->routeIs('transport.lien.update')) {
            return route('transport.lien.edit', $this->route('transport'));
        }

        if (! $this->routeIs('transport.portail.*')) {
            return parent::getRedirectUrl();
        }

        $type = $this->saisieLimitee() ? 'initial' : $this->input('type_devis');

        return TransportLienPartage::url($this->route('token'), in_array($type, ['initial', 'complementaire'], true) ? $type : null);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $montant = ['nullable', 'regex:/^\d{1,10}(\.\d{1,4})?$/D'];
        $rules = [
            'type_devis' => ['required', Rule::in(['initial', 'complementaire'])],
            'action' => ['required', Rule::in(['brouillon', 'soumettre'])],
            'brouillon_id' => ['nullable', 'uuid'],
            'revision' => ['nullable', 'integer', 'min:0'],
            'mode_tarification' => ['exclude_unless:type_devis,initial', 'nullable', Rule::in(array_keys(Transport::MODES))],
            'infos_prestataire' => ['exclude_unless:type_devis,initial', 'nullable', 'array:nom_societe,type_vehicule,modele_vehicule,annee_vehicule,capacite'],
            'infos_prestataire.nom_societe' => ['nullable', 'string', 'max:150'],
            'infos_prestataire.type_vehicule' => ['nullable', Rule::in(array_keys(Transport::VEHICULES))],
            'infos_prestataire.modele_vehicule' => ['nullable', 'string', 'max:120'],
            'infos_prestataire.annee_vehicule' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'infos_prestataire.capacite' => ['nullable', 'integer', 'between:1,500'],
            'prix_forfait' => $montant,
            'notes_generales' => ['nullable', 'string', 'max:8000'],
            'jours' => ['nullable', 'array', 'max:100'],
            'jours.*' => ['array:prix,notes'],
            'jours.*.prix' => $montant,
            'jours.*.notes' => ['nullable', 'string', 'max:4000'],
            'extras' => ['nullable', 'array', 'max:200'],
            'extras.*' => ['array:prix,devise'],
            'extras.*.prix' => $montant,
            'extras.*.devise' => ['nullable', 'regex:/^[A-Z]{3}$/D'],
        ];

        if ($this->saisieLimitee()) {
            $rules['type_devis'] = ['required', Rule::in(['initial'])];
            $rules['jours.*'] = ['array:prix'];

            foreach (['voyage_id', 'groupe_id', 'circuit', 'notes_generales', 'extras'] as $champ) {
                $rules[$champ] = ['prohibited'];
            }
        }

        return $rules;
    }

    private function saisieLimitee(): bool
    {
        return $this->routeIs('transport.lien.update') || $this->attributes->get('transportShare')?->saisie_tarifs;
    }
}
