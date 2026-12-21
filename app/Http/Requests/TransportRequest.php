<?php

namespace App\Http\Requests;

use App\Models\Transport;
use DateTimeImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $voyageId = $this->input('voyage_id');
        $montant = 'regex:/^\d{1,10}(\.\d{1,4})?$/D';

        return [
            'voyage_id' => ['bail', 'required', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'groupe_id' => ['bail', 'required', 'uuid', Rule::exists('groupes', 'id')->withoutTrashed()
                ->where('voyage_id', is_string($voyageId) ? $voyageId : '')],
            'organisation' => ['required', Rule::in(['unique', 'multiple'])],
            'prestations' => ['required', 'array', 'list', 'min:1', 'max:60'],
            'prestations.*' => ['required', 'array:transporteur_id,nouveau_transporteur,zones,date_debut,date_fin,type_vehicule,modele_vehicule,annee_vehicule,capacite,devise,mode_tarification_prevu,prix_forfait,prix_trajets_extra,pourboire,nombre_jours,jours'],
            'prestations.*.transporteur_id' => ['bail', 'nullable', 'uuid', Rule::exists('transporteurs', 'id')->withoutTrashed()],
            'prestations.*.nouveau_transporteur' => ['nullable', 'array:nom,telephone,whatsapp,email,contact_nom'],
            'prestations.*.nouveau_transporteur.nom' => ['nullable', 'string', 'max:150'],
            'prestations.*.nouveau_transporteur.telephone' => ['nullable', 'string', 'max:50'],
            'prestations.*.nouveau_transporteur.whatsapp' => ['nullable', 'string', 'max:50'],
            'prestations.*.nouveau_transporteur.email' => ['nullable', 'email', 'max:255'],
            'prestations.*.nouveau_transporteur.contact_nom' => ['nullable', 'string', 'max:150'],
            'prestations.*.zones' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'prestations.*.zones.*' => ['required', 'array:pays,ville'],
            'prestations.*.zones.*.pays' => ['required', 'string', 'max:100'],
            'prestations.*.zones.*.ville' => ['nullable', 'string', 'max:100'],
            'prestations.*.date_debut' => ['required', 'date_format:Y-m-d'],
            'prestations.*.date_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:prestations.*.date_debut'],
            'prestations.*.type_vehicule' => ['nullable', Rule::in(array_keys(Transport::VEHICULES))],
            'prestations.*.modele_vehicule' => ['nullable', 'string', 'max:120'],
            'prestations.*.annee_vehicule' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'prestations.*.capacite' => ['nullable', 'integer', 'between:1,500'],
            'prestations.*.devise' => ['required', 'regex:/^[A-Z]{3}$/D'],
            'prestations.*.mode_tarification_prevu' => ['required', Rule::in(array_keys(Transport::MODES))],
            'prestations.*.prix_forfait' => ['nullable', $montant],
            'prestations.*.prix_trajets_extra' => ['nullable', 'array'],
            'prestations.*.prix_trajets_extra.*' => ['nullable', $montant],
            'prestations.*.pourboire' => ['nullable', 'bail', $montant, 'numeric', 'gt:0'],
            'prestations.*.nombre_jours' => ['nullable', 'integer', 'between:1,100'],
            'prestations.*.jours' => ['nullable', 'array', 'list', 'max:100'],
            'prestations.*.jours.*' => ['required', 'array:date,titre,notes,prix,etapes,extras'],
            'prestations.*.jours.*.date' => ['required', 'date_format:Y-m-d'],
            'prestations.*.jours.*.titre' => ['nullable', 'string', 'max:150'],
            'prestations.*.jours.*.notes' => ['nullable', 'string', 'max:4000'],
            'prestations.*.jours.*.prix' => ['nullable', $montant],
            'prestations.*.jours.*.etapes' => ['nullable', 'array', 'list', 'max:60'],
            'prestations.*.jours.*.etapes.*' => ['required', 'array:nom_lieu'],
            'prestations.*.jours.*.etapes.*.nom_lieu' => ['required', 'string', 'max:200'],
            'prestations.*.jours.*.extras' => ['nullable', 'array', 'list', 'max:200'],
            'prestations.*.jours.*.extras.*' => ['required', 'array:description,prix'],
            'prestations.*.jours.*.extras.*.description' => ['required', 'string', 'max:255'],
            'prestations.*.jours.*.extras.*.prix' => ['nullable', $montant],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('prestations_json')) {
            $contenu = $this->input('prestations_json');
            $this->merge(['prestations' => is_string($contenu) && strlen($contenu) < 2000000 ? json_decode($contenu, true) : null]);
        }

        $prestations = $this->input('prestations');

        if (is_array($prestations)) {
            foreach ($prestations as &$prestation) {
                if (is_array($prestation) && is_string($prestation['devise'] ?? null)) {
                    $prestation['devise'] = strtoupper($prestation['devise']);
                }
            }

            $this->merge(['prestations' => $prestations]);
        }
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $prestations = $this->input('prestations');
            $unique = $this->input('organisation') === 'unique';
            $prestationsParPays = [];

            if ($unique && count($prestations) !== 1) {
                $validator->errors()->add('prestations', 'Sélectionnez une seule prestation pour cette organisation.');
            }

            foreach ($prestations as $index => $prestation) {
                $nouveau = $prestation['nouveau_transporteur'] ?? [];
                $nom = filled($nouveau['nom'] ?? null);

                if ($nom && filled($prestation['transporteur_id'] ?? null)) {
                    $validator->errors()->add("prestations.$index.transporteur_id", 'Choisissez une agence existante ou saisissez une nouvelle agence.');
                }

                if (! $nom && collect($nouveau)->contains(fn (?string $valeur): bool => filled($valeur))) {
                    $validator->errors()->add("prestations.$index.nouveau_transporteur.nom", 'Renseignez le nom de l’agence pour enregistrer ses coordonnées.');
                }

                if (! $unique) {
                    $depart = $prestation['zones'][0];
                    $pays = mb_strtolower(trim($depart['pays']));
                    $prestationsParPays[$pays][] = [$index, $depart['ville'] ?? null];

                    foreach (array_slice($prestation['zones'], 1, preserve_keys: true) as $position => $zone) {
                        if (mb_strtolower(trim($zone['pays'])) !== $pays) {
                            $validator->errors()->add("prestations.$index.zones.$position.pays", 'Les villes de cette prestation doivent appartenir au pays sélectionné.');
                        }

                        if (blank($zone['ville'] ?? null)) {
                            $validator->errors()->add("prestations.$index.zones.$position.ville", 'Renseignez le nom de la ville couverte.');
                        }
                    }
                }

                $this->verifierSaisieInitiale($validator, $prestation, $index);
            }

            foreach ($prestationsParPays as $lignes) {
                if (count($lignes) < 2) {
                    continue;
                }

                foreach ($lignes as [$index, $ville]) {
                    if (blank($ville)) {
                        $validator->errors()->add("prestations.$index.zones.0.ville", 'Indiquez la ville de départ de chaque prestation dans ce pays.');
                    }
                }
            }
        }];
    }

    /** @param array<string, mixed> $prestation */
    private function verifierSaisieInitiale(Validator $validator, array $prestation, int $index): void
    {
        $jours = $prestation['jours'] ?? [];
        $nombreJours = $prestation['nombre_jours'] ?? null;
        $edition = $this->route('transport') !== null;

        if ($edition && ! empty($prestation['prix_trajets_extra'])) {
            $validator->errors()->add("prestations.$index.prix_trajets_extra", 'Modifiez les prix des trajets extra depuis la fiche de la prestation.');
        }

        if (filled($prestation['prix_forfait'] ?? null) && ($prestation['mode_tarification_prevu'] !== 'forfait' || $edition)) {
            $validator->errors()->add("prestations.$index.prix_forfait", 'Renseignez le forfait dans le mode Prix total / Forfait ou sur la page Devis.');
        }

        if ($edition && ($nombreJours !== null || $jours !== [] || filled($prestation['pourboire'] ?? null))) {
            $validator->errors()->add("prestations.$index.jours", 'Modifiez le circuit, le devis et les pourboires depuis la fiche de la prestation.');

            return;
        }

        if ($nombreJours !== null && count($jours) !== (int) $nombreJours) {
            $validator->errors()->add("prestations.$index.nombre_jours", 'Le nombre de journées doit correspondre au nombre de jours choisi.');
        }

        if ($jours === []) {
            return;
        }

        $debut = new DateTimeImmutable($prestation['date_debut']);
        $fin = new DateTimeImmutable($prestation['date_fin']);
        if ($nombreJours === null && $debut->diff($fin)->days >= 100) {
            $validator->errors()->add("prestations.$index.date_fin", 'Le circuit prend en charge jusqu’à 100 journées par prestation.');
        }

        if (array_sum(array_map(fn (array $jour): int => count($jour['extras'] ?? []), $jours)) > 200) {
            $validator->errors()->add("prestations.$index.jours", 'Une prestation peut contenir au maximum 200 extras.');
        }

        $dates = [];
        foreach ($jours as $position => $jour) {
            $date = $jour['date'];
            if (isset($dates[$date]) || $date < $prestation['date_debut'] || $date > $prestation['date_fin']) {
                $validator->errors()->add("prestations.$index.jours.$position.date", 'Chaque journée doit être unique et comprise dans les dates de la prestation.');
            }
            $dates[$date] = true;

            if ($prestation['mode_tarification_prevu'] !== 'journalier' && filled($jour['prix'] ?? null)) {
                $validator->errors()->add("prestations.$index.jours.$position.prix", 'Sélectionnez Prix par jour pour renseigner un tarif journalier.');
            }
        }
    }
}
