<?php

namespace App\Http\Requests;

use App\Models\Intervenant;
use App\Services\ProgrammeGroupe;
use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IntervenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $prix = $this->input('prix');
        $devise = $this->input('devise');

        if (is_string($prix)) {
            $this->merge(['prix' => str_replace(',', '.', $prix)]);
        }

        if (is_string($devise)) {
            $this->merge(['devise' => strtoupper($devise)]);
        }

        if ($this->has('prix_programme_json')) {
            $json = $this->input('prix_programme_json');
            $this->merge(['prix_programme' => is_string($json) ? (json_decode($json, true, 8) ?? $json) : $json]);
        }

        $prixProgramme = $this->input('prix_programme');

        if (is_array($prixProgramme)) {
            $normaliserPrix = fn (mixed $montant): mixed => is_string($montant) ? str_replace(',', '.', $montant) : $montant;

            foreach ($prixProgramme as $date => $jour) {
                if (is_array($jour)) {
                    $prixProgramme[$date]['prix'] = $normaliserPrix($jour['prix'] ?? null);

                    if (is_array($jour['extras'] ?? null)) {
                        $prixProgramme[$date]['extras'] = array_map($normaliserPrix, $jour['extras']);
                    }
                }
            }

            $this->merge(['prix_programme' => $prixProgramme]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $voyageId = $this->input('voyage_id');
        $groupeId = $this->input('groupe_id');
        $guideFourni = $this->input('type') === 'guide' && $this->input('origine') === 'transport';
        $modes = $guideFourni ? array_keys(Intervenant::MODES) : ['journalier', 'forfait'];
        $montant = 'regex:/\A\d{1,8}(?:\.\d{1,2})?\z/';

        return [
            'voyage_id' => ['bail', 'required', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'groupe_id' => ['bail', 'required', 'uuid', Rule::exists('groupes', 'id')->withoutTrashed()
                ->where('voyage_id', is_string($voyageId) ? $voyageId : '')],
            'type' => ['required', Rule::in(array_keys(Intervenant::TYPES))],
            'origine' => ['exclude_unless:type,guide', 'required', Rule::in(array_keys(Intervenant::ORIGINES))],
            'transport_id' => $guideFourni
                ? ['bail', 'required', 'uuid', Rule::exists('transports', 'id')->where('groupe_id', is_string($groupeId) ? $groupeId : '')]
                : ['exclude'],
            'nom' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:50'],
            'langue' => ['nullable', 'string', 'max:50'],
            'pays' => ['required', 'string', 'max:120'],
            'ville' => ['nullable', 'string', 'max:120'],
            'date_debut' => ['required', 'date_format:Y-m-d'],
            'date_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'mode_tarification' => ['required', Rule::in($modes)],
            'prix' => ['exclude_if:mode_tarification,inclus', 'nullable', $montant],
            'devise' => ['exclude_if:mode_tarification,inclus', 'required_with:prix', 'nullable', 'regex:/\A[A-Z]{3}\z/'],
            'nombre_jours' => ['exclude_unless:mode_tarification,journalier', 'nullable', 'integer', 'between:1,65535'],
            'tarification_programme' => ['exclude_unless:mode_tarification,journalier', 'sometimes', 'accepted'],
            'prix_programme' => ['exclude_unless:mode_tarification,journalier', 'nullable', 'array', 'max:'.ProgrammeGroupe::MAXIMUM_JOURS],
            'prix_programme.*' => ['array:prix,extras'],
            'prix_programme.*.prix' => ['nullable', $montant],
            'prix_programme.*.extras' => ['nullable', 'array'],
            'prix_programme.*.extras.*' => ['nullable', $montant],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('mode_tarification') !== 'journalier' || $validator->errors()->hasAny(['date_debut', 'date_fin', 'nombre_jours'])) {
                return;
            }

            if ($this->boolean('tarification_programme') || $this->input('prix_programme') !== null) {
                if ($validator->errors()->isEmpty() && blank($this->input('devise'))) {
                    foreach ($this->input('prix_programme') ?? [] as $jour) {
                        if (filled($jour['prix'] ?? null) || array_filter($jour['extras'] ?? [], filled(...)) !== []) {
                            $validator->errors()->add('devise', 'Sélectionnez une devise pour les prix du programme.');

                            break;
                        }
                    }
                }

                return;
            }

            $joursDisponibles = min($this->joursDansLaPeriode(), 65535);

            if (($this->input('nombre_jours') ?? $this->joursDansLaPeriode()) > $joursDisponibles) {
                $validator->errors()->add('nombre_jours', 'Indiquez un nombre de jours facturés de 1 à '.$joursDisponibles.' pour cette période.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function donnees(): array
    {
        $donnees = $this->validated() + array_fill_keys(['origine', 'transport_id', 'contact', 'langue', 'ville', 'prix', 'devise', 'nombre_jours'], null);

        if ($donnees['mode_tarification'] === 'journalier') {
            $donnees['nombre_jours'] ??= $this->joursDansLaPeriode();
        }

        return $donnees;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'voyage_id.exists' => 'Ce voyage est indisponible.',
            'groupe_id.exists' => 'Sélectionnez un groupe de ce voyage.',
            'transport_id.required' => 'Sélectionnez le transport qui fournit le guide.',
            'transport_id.exists' => 'Sélectionnez un transport de ce groupe.',
            'mode_tarification.in' => 'Sélectionnez un mode de tarification compatible avec cet intervenant.',
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
            'prix.regex' => 'Saisissez un prix positif ou nul, avec au plus deux décimales.',
            'prix_programme.*.prix.regex' => 'Saisissez un prix du jour positif ou nul, avec au plus deux décimales.',
            'prix_programme.*.extras.*.regex' => 'Saisissez un prix de visite extra positif ou nul, avec au plus deux décimales.',
            'devise.regex' => 'Sélectionnez un code devise de trois lettres.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'voyage_id' => 'voyage',
            'groupe_id' => 'groupe',
            'transport_id' => 'transport',
            'type' => 'type d’intervenant',
            'origine' => 'origine du guide',
            'nom' => 'nom et prénom',
            'mode_tarification' => 'mode de tarification',
            'date_debut' => 'date de début',
            'date_fin' => 'date de fin',
            'nombre_jours' => 'nombre de jours',
        ];
    }

    private function joursDansLaPeriode(): int
    {
        $debut = new DateTimeImmutable($this->input('date_debut'));
        $fin = new DateTimeImmutable($this->input('date_fin'));

        return (int) $debut->diff($fin)->days + 1;
    }
}
