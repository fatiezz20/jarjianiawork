<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\Voyage;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgrammeGroupeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('sqlite', config('database.default'));
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
    }

    public function test_the_programme_uses_the_group_departure_and_follows_the_calendar(): void
    {
        $voyage = Voyage::create($this->voyageData() + [
            'programme_inclus' => "Transferts aéroport\nPetit-déjeuner",
            'programme_non_inclus' => "Vols internationaux\nAssurance voyage",
            'programme_jours' => [
                ['titre' => 'Accueil à Bogotá', 'description' => 'Transfert vers le centre-ville'],
                ['titre' => 'Visite de la vieille ville', 'description' => 'Départ après le petit-déjeuner'],
                ['titre' => 'Journée en altitude', 'description' => 'Randonnée accompagnée'],
            ],
        ]);
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-02-28', 'date_retour' => '2028-03-04',
        ]);
        $hotel = Hotel::factory()->create(['nom' => 'Hôtel de la Candelaria', 'ville' => 'Bogotá']);
        $voyage->hotels()->attach($hotel, ['nombre_nuits' => 2]);
        $filtres = ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id];

        $this->get(route('programmes.show', $groupe))->assertOk()
            ->assertViewHas('dateDebutProgramme', fn (CarbonInterface $date): bool => $date->toDateString() === '2028-02-28')
            ->assertViewHas('dateFinProgramme', fn (CarbonInterface $date): bool => $date->toDateString() === '2028-03-01')
            ->assertSee(route('programmes.edit', $filtres))
            ->assertSee('href="'.route('programmes.index').'"', false)
            ->assertSeeText('Groupe Carnaval')->assertSeeText('04/03/2028')
            ->assertSeeTextInOrder(['Accueil à Bogotá', 'Visite de la vieille ville', 'Journée en altitude'])
            ->assertViewHas('jours', fn (array $jours): bool => array_keys($jours) === ['2028-02-28', '2028-02-29', '2028-03-01'])
            ->assertDontSeeText('Transfert vers le centre-ville')
            ->assertSeeTextInOrder(['Transferts aéroport', 'Petit-déjeuner'])
            ->assertSeeTextInOrder(['Vols internationaux', 'Assurance voyage'])
            ->assertDontSeeText('Hôtel de la Candelaria')
            ->assertDontSeeText('Ajouter un hôtel')
            ->assertDontSee('name="date_jour_1"', false);
    }

    public function test_the_programme_rejects_groups_from_other_trips(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $autreVoyage = Voyage::create(array_replace($this->voyageData(), ['nom' => 'Circuit Carthage']));
        $groupe = $autreVoyage->groupes()->create([
            'nom' => 'Groupe Carthage', 'reference' => 'CARTH-1',
            'date_depart' => '2028-02-28', 'date_retour' => '2028-03-04',
        ]);

        $this->from(route('programmes.edit'))->get(route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]))
            ->assertRedirect(route('programmes.edit'))->assertSessionHasErrors('groupe_id');
    }

    public function test_the_index_lists_saved_programmes_without_rendering_their_days(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $dates = ['date_depart' => '2028-02-28', 'date_retour' => '2028-03-04'];
        $groupe = $voyage->groupes()->create($dates + [
            'nom' => 'Groupe des Andes', 'reference' => 'AND-1', 'programme_titre' => 'Circuit en altitude',
            'programme_date_debut' => '2028-02-29', 'programme_date_fin' => '2028-03-02',
            'programme_jours' => ['2028-02-29' => ['titre' => 'Acclimatation', 'trajets' => 'Navette vers le refuge']],
        ]);
        $groupeSansProgramme = $voyage->groupes()->create($dates + ['nom' => 'Groupe en préparation', 'reference' => 'AND-2']);
        $groupeSansTitre = $voyage->groupes()->create($dates + [
            'nom' => 'Groupe du plateau', 'reference' => 'AND-4',
            'programme_jours' => ['2028-03-01' => ['titre' => 'Arrivée au plateau']],
        ]);
        $groupeArchive = $voyage->groupes()->create($dates + [
            'nom' => 'Groupe archivé', 'reference' => 'AND-3', 'programme_titre' => 'Programme d’un groupe archivé',
        ]);
        $groupeArchive->delete();

        $ancienVoyage = Voyage::create(array_replace($this->voyageData(), [
            'nom' => 'Circuit du littoral', 'programme_jours' => [['titre' => 'Randonnée sur la côte']],
        ]));
        $groupeAncien = $ancienVoyage->groupes()->create($dates + ['nom' => 'Groupe côtier', 'reference' => 'COT-1']);
        $groupeSansModele = $ancienVoyage->groupes()->create($dates + [
            'nom' => 'Groupe sans programme', 'reference' => 'COT-2', 'programme_jours' => [],
        ]);
        $voyageArchive = Voyage::create(array_replace($this->voyageData(), ['nom' => 'Circuit archivé']));
        $groupeVoyageArchive = $voyageArchive->groupes()->create($dates + [
            'nom' => 'Groupe du voyage archivé', 'reference' => 'ARC-1', 'programme_titre' => 'Programme du voyage archivé',
        ]);
        $voyageArchive->delete();

        $this->get(route('programmes.index'))->assertOk()
            ->assertSee('<table', false)
            ->assertSee('href="'.route('programmes.edit').'"', false)
            ->assertSeeText('Circuit en altitude')
            ->assertSeeText('Circuit Colombie')
            ->assertSeeText('Groupe des Andes')
            ->assertSeeTextInOrder(['29/02/2028', '02/03/2028'])
            ->assertSee(route('programmes.show', $groupe))
            ->assertSee('aria-hidden="true">visibility</span>', false)
            ->assertSee(route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]))
            ->assertSeeText('Groupe du plateau')
            ->assertSee(route('programmes.show', $groupeSansTitre))
            ->assertSeeText('Groupe côtier')
            ->assertSee(route('programmes.show', $groupeAncien))
            ->assertDontSeeText('Navette vers le refuge')
            ->assertDontSeeText('Randonnée sur la côte')
            ->assertDontSeeText('Groupe en préparation')
            ->assertDontSeeText('Groupe sans programme')
            ->assertDontSeeText('Programme d’un groupe archivé')
            ->assertDontSeeText('Programme du voyage archivé')
            ->assertDontSee('<details', false);

        foreach ([$groupeSansProgramme, $groupeSansModele, $groupeArchive, $groupeVoyageArchive] as $groupeInvisible) {
            $this->get(route('programmes.show', $groupeInvisible))->assertNotFound();
        }
    }

    public function test_the_voyage_form_stores_ordered_programme_days_with_the_included_and_excluded_items(): void
    {
        $jours = [
            ['titre' => 'Arrivée', 'description' => 'Accueil à l’aéroport'],
            ['titre' => 'Visite du musée', 'description' => 'Rendez-vous à neuf heures'],
        ];

        $this->post(route('voyages.store'), $this->voyageData() + [
            'programme_jours' => $jours,
            'programme_inclus' => "Transport en autocar\nDeux nuits à l’hôtel",
            'programme_non_inclus' => "Repas du soir\nDépenses personnelles",
        ])
            ->assertSessionHasNoErrors()->assertRedirect(route('voyages.index'));

        $voyage = Voyage::sole();
        $this->assertSame($jours, $voyage->programme_jours);
        $this->assertSame("Transport en autocar\nDeux nuits à l’hôtel", $voyage->programme_inclus);
        $this->assertSame("Repas du soir\nDépenses personnelles", $voyage->programme_non_inclus);
    }

    public function test_the_voyage_form_requires_a_title_for_a_programme_day(): void
    {
        $this->from(route('voyages.create'))->post(route('voyages.store'), $this->voyageData() + [
            'programme_jours' => [['description' => 'Transfert vers l’hôtel']],
        ])->assertRedirect(route('voyages.create'))->assertSessionHasErrors('programme_jours.0.titre');

        $this->assertDatabaseEmpty('voyages');
    }

    public function test_editing_a_voyage_preserves_the_pdf_and_can_replace_or_clear_its_programme_days(): void
    {
        Storage::fake('local');
        $cheminPdf = 'programmes/existant.pdf';
        Storage::disk('local')->put($cheminPdf, '%PDF-1.4 test');
        $jours = [['titre' => 'Arrivée', 'description' => 'Accueil à l’aéroport']];
        $voyage = Voyage::create($this->voyageData() + [
            'programme_jours' => $jours,
            'programme_pdf_path' => $cheminPdf,
            'programme_inclus' => 'Visite guidée',
            'programme_non_inclus' => 'Repas du soir',
        ]);
        $url = route('voyages.update', $voyage);
        $base = array_replace($this->voyageData(), ['nom' => 'Circuit modifié']);

        $this->put($url, $base)->assertSessionHasNoErrors()->assertRedirect(route('voyages.index'));
        $voyage->refresh();
        $this->assertSame('Circuit modifié', $voyage->nom);
        $this->assertSame($jours, $voyage->programme_jours);

        $nouveauxJours = [['titre' => 'Excursion', 'description' => 'Visite du village']];
        $this->put($url, $base + ['programme_modifie' => '1', 'programme_jours' => $nouveauxJours])
            ->assertSessionHasNoErrors()->assertRedirect(route('voyages.index'));
        $this->assertSame($nouveauxJours, $voyage->fresh()->programme_jours);

        $this->put($url, $base + ['programme_modifie' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect(route('voyages.index'));
        $voyage->refresh();
        $this->assertSame([], $voyage->programme_jours);
        $this->assertSame($cheminPdf, $voyage->programme_pdf_path);
        $this->assertSame('Visite guidée', $voyage->programme_inclus);
        $this->assertSame('Repas du soir', $voyage->programme_non_inclus);
        Storage::disk('local')->assertExists($cheminPdf);
    }

    public function test_the_dedicated_editor_saves_programme_days_for_only_the_selected_group(): void
    {
        $joursCommuns = [['titre' => 'Accueil du circuit commun', 'description' => 'Promenade avec le guide']];
        $voyage = Voyage::create($this->voyageData() + [
            'programme_jours' => $joursCommuns,
        ]);
        $hotel = Hotel::factory()->create(['nom' => 'Hôtel du centre', 'ville' => 'Bogotá']);
        $voyage->hotels()->attach($hotel, ['nombre_nuits' => 2]);
        $anciensChamps = [
            'description' => 'Promenade dans le quartier colonial',
            'visites' => 'Musée de l’Or',
            'etapes' => 'Place Bolívar',
            'activites_extra' => 'Atelier de cuisine',
            'retraits' => 'Arrêt au marché',
        ];
        $groupe = $voyage->groupes()->create([
            'nom' => 'Premier groupe', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
            'programme_jours' => ['2028-03-02' => $anciensChamps],
        ]);
        $autreGroupe = $voyage->groupes()->create([
            'nom' => 'Second groupe', 'reference' => 'CAR-2',
            'date_depart' => '2028-03-08', 'date_retour' => '2028-03-14',
            'programme_date_debut' => '2028-03-09',
        ]);
        $filtres = ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id];
        $trajetsExtra = [
            ['trajet' => 'Navette du soir', 'inclus' => true],
            ['trajet' => 'Retour en taxi', 'inclus' => false],
        ];
        $jour = [
            'titre' => 'Visite du centre',
            'trajets' => 'Navette privée depuis l’hôtel',
            'hotel_id' => $hotel->id,
        ];

        $this->get(route('programmes.edit', $filtres))->assertOk()
            ->assertSee(route('programmes.update', $groupe))
            ->assertSeeText('Premier groupe')
            ->assertSeeTextInOrder(['Date de départ', '01/03/2028', 'Date de retour', '07/03/2028', 'Durée', '7 jours'])
            ->assertSee('type="hidden" name="voyage_id" value="'.$voyage->id.'"', false)
            ->assertDontSee('name="date_depart"', false)
            ->assertDontSee('name="date_retour"', false)
            ->assertSee('name="programme_titre"', false);

        $programme = [
            'voyage_id' => $voyage->id,
            'programme_titre' => 'Découverte de Bogotá',
            'programme_date_debut' => '2028-03-02',
            'programme_date_fin' => '2028-03-04',
            'programme_inclus' => "Visite du centre\nDéjeuner",
            'programme_non_inclus' => 'Dîner',
        ];
        $this->put(route('programmes.update', $groupe), $programme + [
            'programme_jours' => ['2028-03-02' => $jour + ['trajets_extra' => json_encode($trajetsExtra, JSON_THROW_ON_ERROR)]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('programmes.show', $groupe));

        $this->get(route('programmes.show', $groupe))->assertOk()
            ->assertViewHas('dateDebutProgramme', fn (CarbonInterface $date): bool => $date->toDateString() === '2028-03-02')
            ->assertViewHas('dateFinProgramme', fn (CarbonInterface $date): bool => $date->toDateString() === '2028-03-04')
            ->assertViewHas('jours', fn (array $jours): bool => array_keys($jours) === ['2028-03-02', '2028-03-03', '2028-03-04'])
            ->assertSeeText('Découverte de Bogotá')
            ->assertSeeTextInOrder([
                'Visite du centre', 'Navette privée depuis l’hôtel', 'Navette du soir', 'Inclus',
                'Retour en taxi', 'Non inclus', 'Hôtel du centre', 'Jour 2',
            ])
            ->assertDontSeeText('Promenade dans le quartier colonial')
            ->assertDontSeeText('Musée de l’Or')
            ->assertDontSeeText('Place Bolívar')
            ->assertDontSeeText('Atelier de cuisine')
            ->assertDontSeeText('Arrêt au marché')
            ->assertDontSeeText('Accueil du circuit commun');

        $this->get(route('programmes.show', $autreGroupe))->assertOk()
            ->assertSeeText('Accueil du circuit commun')
            ->assertDontSeeText('Découverte de Bogotá');

        $groupe->refresh();
        $jourAttendu = $jour + $anciensChamps + ['trajets_extra' => $trajetsExtra];
        $jourEnregistre = $groupe->programme_jours['2028-03-02'];
        ksort($jourAttendu);
        ksort($jourEnregistre);
        $this->assertSame($jourAttendu, $jourEnregistre);
        $this->assertSame('Découverte de Bogotá', $groupe->programme_titre);
        $this->assertSame('2028-03-02', $groupe->programme_date_debut?->toDateString());
        $this->assertSame('2028-03-04', $groupe->programme_date_fin?->toDateString());
        $this->assertSame('2028-03-09', $autreGroupe->fresh()->programme_date_debut?->toDateString());
        $this->assertNull($autreGroupe->fresh()->programme_date_fin);
        $this->assertNull($autreGroupe->fresh()->programme_jours);
        $this->assertSame('2028-03-01', $groupe->date_depart->toDateString());
        $voyage->refresh();
        $this->assertSame("Visite du centre\nDéjeuner", $voyage->programme_inclus);
        $this->assertSame('Dîner', $voyage->programme_non_inclus);
        $this->assertSame($joursCommuns, $voyage->programme_jours);

        $this->put(route('programmes.update', $groupe), $programme + [
            'programme_jours' => ['2028-03-02' => array_replace($jour, ['hotel_id' => null, 'trajets_extra' => '[]'])],
        ])->assertSessionHasNoErrors()->assertRedirect(route('programmes.show', $groupe));

        $jourEnregistre = $groupe->fresh()->programme_jours['2028-03-02'];
        $this->assertSame([], $jourEnregistre['trajets_extra'] ?? []);
        $this->assertNull($jourEnregistre['hotel_id'] ?? null);
    }

    public function test_the_dedicated_editor_requires_a_title_and_rejects_invalid_group_or_date(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
        ]);
        $autreVoyage = Voyage::create(array_replace($this->voyageData(), ['nom' => 'Circuit Carthage']));
        $autreGroupe = $autreVoyage->groupes()->create([
            'nom' => 'Groupe Carthage', 'reference' => 'CARTH-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
        ]);
        $page = route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]);
        $url = route('programmes.update', $groupe);
        $programme = [
            'voyage_id' => $voyage->id,
            'programme_titre' => 'Programme',
            'programme_date_debut' => '2028-03-02',
            'programme_date_fin' => '2028-03-05',
        ];

        $this->from($page)->put(route('programmes.update', $autreGroupe), $programme)
            ->assertRedirect($page)->assertSessionHasErrors('voyage_id');
        $this->from($page)->put($url, array_replace($programme, ['programme_date_debut' => '2028-02-29']))
            ->assertRedirect($page)->assertSessionHasErrors('programme_date_debut');
        $this->from($page)->put($url, array_replace($programme, ['programme_date_fin' => '2028-03-08']))
            ->assertRedirect($page)->assertSessionHasErrors('programme_date_fin');
        $this->from($page)->put($url, array_replace($programme, ['programme_date_fin' => '2028-03-01']))
            ->assertRedirect($page)->assertSessionHasErrors('programme_date_fin');
        $this->from($page)->put($url, [
            'voyage_id' => $voyage->id,
        ])->assertRedirect($page)->assertSessionHasErrors(['programme_titre', 'programme_date_debut', 'programme_date_fin']);

        $this->assertNull($groupe->fresh()->programme_date_debut);
        $this->assertNull($autreGroupe->fresh()->programme_date_debut);
        $this->assertNull($groupe->fresh()->programme_titre);
        $this->assertNull($autreGroupe->fresh()->programme_titre);
    }

    public function test_a_new_group_editor_lists_groups_for_its_voyage_and_starts_with_each_travel_day(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe de mars', 'reference' => 'MAR-1',
            'date_depart' => '2028-03-31', 'date_retour' => '2028-04-01',
        ]);
        $voyage->groupes()->create([
            'nom' => 'Groupe d’avril', 'reference' => 'AVR-1',
            'date_depart' => '2028-04-08', 'date_retour' => '2028-04-09',
        ]);
        $autreVoyage = Voyage::create(array_replace($this->voyageData(), ['nom' => 'Circuit Carthage']));
        $autreVoyage->groupes()->create([
            'nom' => 'Groupe hors voyage', 'reference' => 'CARTH-1',
            'date_depart' => '2028-03-31', 'date_retour' => '2028-04-01',
        ]);

        $editeur = $this->get(route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]))
            ->assertOk()
            ->assertSeeText('Groupe de mars')
            ->assertSeeText('Groupe d’avril')
            ->assertDontSeeText('Groupe hors voyage')
            ->assertSeeTextInOrder(['2 jours', 'Jour 1', '31/03/2028', 'Jour 2', '01/04/2028'])
            ->assertSee('name="programme_date_debut" type="date" value="2028-03-31"', false)
            ->assertSee('name="programme_date_fin" type="date" value="2028-04-01"', false)
            ->assertSee('programme_jours[2028-03-31][trajets_extra]', false)
            ->assertSee('programme_jours[2028-04-01][hotel_id]', false)
            ->assertDontSee('[activites_extra]', false)
            ->assertDontSee('[retraits]', false)
            ->assertDontSeeText('Ajouter un jour')
            ->assertDontSee('data-programme-edition-retirer', false);

        $joursInitiaux = explode('<template data-programme-edition-modele>', $editeur->getContent(), 2)[0];
        $this->assertStringNotContainsString('Jour 3</span>', $joursInitiaux);
    }

    public function test_the_editor_offers_only_active_hotels_associated_with_the_selected_voyage(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
        ]);
        $hotel = Hotel::factory()->create(['nom' => 'Hôtel du centre', 'ville' => 'Bogotá']);
        $hotelArchive = Hotel::factory()->create(['nom' => 'Ancien hôtel du circuit']);
        $hotelSansVoyage = Hotel::factory()->create(['nom' => 'Hôtel hors séjour']);
        $voyage->hotels()->attach([$hotel->id, $hotelArchive->id], ['nombre_nuits' => 2]);
        $hotelArchive->delete();

        $this->get(route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]))->assertOk()
            ->assertSee('name="programme_jours[2028-03-01][hotel_id]"', false)
            ->assertSee('value="'.$hotel->id.'"', false)
            ->assertSeeText('Hôtel du centre')
            ->assertDontSee($hotelArchive->id)
            ->assertDontSee($hotelSansVoyage->id)
            ->assertDontSeeText('Ajouter un hôtel');
    }

    public function test_an_unavailable_hotel_cannot_be_assigned_to_a_day(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $autreVoyage = Voyage::create(array_replace($this->voyageData(), ['nom' => 'Circuit Carthage']));
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
        ]);
        $hotelArchive = Hotel::factory()->create();
        $hotelAutreVoyage = Hotel::factory()->create();
        $voyage->hotels()->attach($hotelArchive, ['nombre_nuits' => 2]);
        $autreVoyage->hotels()->attach($hotelAutreVoyage, ['nombre_nuits' => 2]);
        $hotelArchive->delete();
        $page = route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]);
        $programme = [
            'voyage_id' => $voyage->id,
            'programme_titre' => 'Découverte de Bogotá',
            'programme_date_debut' => '2028-03-02',
            'programme_date_fin' => '2028-03-04',
        ];

        foreach ([$hotelArchive->id, $hotelAutreVoyage->id] as $hotelId) {
            $this->from($page)->put(route('programmes.update', $groupe), $programme + [
                'programme_jours' => ['2028-03-02' => ['hotel_id' => $hotelId]],
            ])->assertRedirect($page)->assertSessionHasErrors('programme_jours.2028-03-02.hotel_id');
        }

        $this->assertNull($groupe->fresh()->programme_jours);
    }

    public function test_an_empty_group_programme_does_not_reuse_the_legacy_voyage_days(): void
    {
        $voyage = Voyage::create($this->voyageData() + [
            'programme_jours' => [['titre' => 'Accueil du circuit commun', 'description' => 'Promenade avec le guide']],
        ]);
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
        ]);
        $this->put(route('programmes.update', $groupe), [
            'voyage_id' => $voyage->id,
            'programme_titre' => 'En préparation',
            'programme_date_debut' => '2028-03-03',
            'programme_date_fin' => '2028-03-04',
        ])->assertSessionHasNoErrors()->assertRedirect(route('programmes.show', $groupe));

        $this->get(route('programmes.show', $groupe))->assertOk()
            ->assertViewHas('jours', fn (array $jours): bool => array_keys($jours) === ['2028-03-03', '2028-03-04'])
            ->assertDontSeeText('Accueil du circuit commun');
    }

    public function test_a_day_outside_the_programme_dates_cannot_be_inserted(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
        ]);
        $page = route('programmes.edit', ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id]);

        $this->from($page)->put(route('programmes.update', $groupe), [
            'voyage_id' => $voyage->id,
            'programme_titre' => 'Découverte de Bogotá',
            'programme_date_debut' => '2028-03-02',
            'programme_date_fin' => '2028-03-04',
            'programme_jours' => ['2028-03-05' => ['trajets' => 'Tour du centre historique']],
        ])->assertRedirect($page)->assertSessionHasErrors('programme_jours');

        $groupe->refresh();
        $this->assertNull($groupe->programme_titre);
        $this->assertNull($groupe->programme_jours);
    }

    public function test_changing_bounds_keeps_routes_on_their_saved_date(): void
    {
        $voyage = Voyage::create($this->voyageData());
        $groupe = $voyage->groupes()->create([
            'nom' => 'Groupe Carnaval', 'reference' => 'CAR-1',
            'date_depart' => '2028-03-01', 'date_retour' => '2028-03-07',
            'programme_date_debut' => '2028-03-02', 'programme_date_fin' => '2028-03-04',
            'programme_titre' => 'Découverte de Bogotá',
            'programme_jours' => [
                '2028-03-02' => ['trajets_extra' => [['trajet' => 'Navette de nuit', 'inclus' => false]]],
                '2028-03-03' => ['trajets' => 'Transfert au marché couvert'],
            ],
        ]);
        $filtres = ['voyage_id' => $voyage->id, 'groupe_id' => $groupe->id];
        $programme = [
            'voyage_id' => $voyage->id,
            'programme_titre' => 'Découverte de Bogotá',
            'programme_date_debut' => '2028-03-03',
            'programme_date_fin' => '2028-03-03',
            'programme_jours' => ['2028-03-03' => ['trajets' => 'Transfert au marché couvert']],
        ];

        $this->put(route('programmes.update', $groupe), $programme)
            ->assertSessionHasNoErrors()->assertRedirect(route('programmes.show', $groupe));

        $this->get(route('programmes.show', $groupe))->assertOk()
            ->assertViewHas('jours', fn (array $jours): bool => array_keys($jours) === ['2028-03-03'])
            ->assertSeeText('Transfert au marché couvert')
            ->assertDontSeeText('Navette de nuit');
        $this->get(route('programmes.edit', $filtres))->assertOk()
            ->assertViewHas('jours', fn (array $jours): bool => $jours['2028-03-02']['trajets_extra'][0]['trajet'] === 'Navette de nuit');

        $this->put(route('programmes.update', $groupe), array_replace($programme, [
            'programme_date_debut' => '2028-03-02',
            'programme_jours' => [
                '2028-03-02' => ['trajets_extra' => [['trajet' => 'Navette de nuit', 'inclus' => false]]],
                ...$programme['programme_jours'],
            ],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('programmes.show', $groupe));

        $this->get(route('programmes.show', $groupe))->assertOk()
            ->assertSeeTextInOrder(['Navette de nuit', 'Transfert au marché couvert']);
    }

    /** @return array{nom: string, destination: string, duree_jours: int, statut: string} */
    private function voyageData(): array
    {
        return ['nom' => 'Circuit Colombie', 'destination' => 'Colombie', 'duree_jours' => 3, 'statut' => 'actif'];
    }
}
