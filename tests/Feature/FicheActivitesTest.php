<?php

namespace Tests\Feature;

use App\Models\EntreeActivite;
use App\Models\FicheActivites;
use App\Models\Groupe;
use App\Models\Voyage;
use Tests\TestCase;

class FicheActivitesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
    }

    public function test_activities_are_available_from_the_services_menu(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertSee(route('activites.index'), false);
        $this->get(route('activites.index'))->assertOk()
            ->assertSeeText('Aucun pays enregistré')->assertSeeText('Aucune activité à afficher.');
        $this->get(route('activites.create'))->assertOk()->assertSeeText('Créez un groupe dans un voyage');
    }

    public function test_a_sheet_can_be_saved_without_prices_and_completed_later(): void
    {
        $groupe = $this->groupe('TH-VN-001');
        $this->get(route('activites.create', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]))
            ->assertOk()->assertSeeText('Calcul automatique')->assertSee('activites.js')
            ->assertSee('Groupe test')->assertSee('x-text="groupe.nom"', false)->assertDontSee('TH-VN-001');

        $reponse = $this->post(route('activites.store'), [
            ...$this->informations($groupe),
            'entrees' => [
                ['nom' => 'Grand Palace'],
                ['nom' => '', 'prix_initial' => '', 'prix_final' => ''],
                ['nom' => 'Safari World', 'prix_initial' => '', 'prix_final' => null],
            ],
        ]);

        $fiche = FicheActivites::query()->sole();
        $reponse->assertRedirect(route('activites.show', $fiche));
        $this->assertSame(['Grand Palace', 'Safari World'], $fiche->entrees->pluck('nom')->all());
        $this->assertSame([null, null], $fiche->entrees->pluck('prix_initial')->all());
        $this->assertSame([null, null], $fiche->entrees->pluck('prix_final')->all());
        $this->get(route('activites.show', $fiche))->assertOk()->assertSeeTextInOrder(['Grand Palace', 'Safari World', 'Prix total initial', 'En attente', 'Prix total final', 'En attente']);
        $this->get(route('activites.edit', $fiche))->assertOk()->assertSeeText('Modifier les entrées et activités')
            ->assertSee('Grand Palace')->assertSee('Groupe test')->assertDontSee('TH-VN-001');

        $this->put(route('activites.update', $fiche), [
            ...$this->informations($groupe),
            'entrees' => [
                ['nom' => 'Grand Palace', 'prix_initial' => '500,25'],
                ['nom' => 'Safari World', 'prix_initial' => '900', 'prix_final' => '850.00'],
            ],
        ])->assertRedirect(route('activites.show', $fiche));

        $this->get(route('activites.show', $fiche))->assertOk()->assertSeeTextInOrder([
            'Grand Palace', '16 008,00 THB', 'Safari World', '28 800,00 THB', '27 200,00 THB',
            'Prix total initial', '44 808,00 THB', 'Prix total final', 'En attente',
        ]);

        $this->put(route('activites.update', $fiche), [
            ...$this->informations($groupe),
            'nombre_personnes' => 30,
            'entrees' => [['nom' => 'Grand Palace', 'prix_initial' => '500,25', 'prix_final' => '0']],
        ])->assertRedirect(route('activites.show', $fiche));

        $this->assertSame('0.00', $fiche->entrees()->sole()->prix_final);
        $this->get(route('activites.show', $fiche))->assertOk()->assertDontSeeText('Safari World')
            ->assertSeeTextInOrder(['Prix total initial', '15 007,50 THB', 'Prix total final', '0,00 THB']);
    }

    public function test_general_fields_and_at_least_one_named_activity_are_required(): void
    {
        $this->post(route('activites.store'))->assertInvalid([
            'voyage_id', 'groupe_id', 'pays', 'categorie', 'nombre_personnes', 'devise',
            'entrees' => 'Ajoutez au moins une entrée ou activité.',
        ]);

        $groupe = $this->groupe('TH-VN-001');
        $autreGroupe = $this->groupe('MYS-001');
        $this->post(route('activites.store'), [
            ...$this->informations($groupe),
            'groupe_id' => $autreGroupe->id,
            'entrees' => [['nom' => '', 'prix_initial' => '0', 'prix_final' => '-1']],
        ])->assertInvalid([
            'groupe_id' => 'Sélectionnez un groupe de ce voyage.',
            'entrees.0.nom' => 'Renseignez le nom de l’activité à la ligne 1.',
            'entrees.0.prix_final' => 'Saisissez un prix final positif ou nul, avec deux décimales au maximum.',
        ]);

        $this->assertDatabaseEmpty('fiches_activites');
    }

    public function test_the_list_filters_by_group_and_country_and_keeps_the_filters_when_paginating(): void
    {
        $groupe = $this->groupe('TH-VN-001');
        $fiche = FicheActivites::factory()->for($groupe)->create(['created_at' => '2026-11-23 10:00:00']);
        FicheActivites::factory()->for($groupe)->count(10)->create(['created_at' => '2026-11-23 11:00:00']);
        $ficheVietnam = FicheActivites::factory()->for($groupe)->create(['pays' => 'Vietnam']);
        FicheActivites::factory()->create(['pays' => 'Malaisie']);
        $autreGroupe = $groupe->replicate(['reference']);
        $autreGroupe->nom = 'Groupe Ambre';
        $autreGroupe->reference = 'TH-VN-002';
        $autreGroupe->save();
        FicheActivites::factory()->for($autreGroupe)->create(['pays' => 'Cambodge']);

        $filtres = ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id, 'pays' => 'Thaïlande'];
        $this->get(route('activites.index', $filtres))->assertOk()->assertSeeText('Page 1 sur 2')
            ->assertSeeInOrder(['>Groupe Ambre</option>', 'selected>Groupe test</option>'], false)
            ->assertSee('<td>Groupe test</td>', false)->assertDontSeeText('Voyage / Groupe')->assertDontSeeText('TH-VN-001')
            ->assertSeeInOrder(['>Tous les pays</option>', 'value="Thaïlande" selected>Thaïlande</option>', '>Vietnam</option>'], false)
            ->assertSee(e(route('activites.index', [...$filtres, 'page' => 2])), false)
            ->assertDontSee(route('activites.show', $ficheVietnam), false)
            ->assertDontSeeText('Malaisie')->assertDontSeeText('Cambodge');

        $this->get(route('activites.index', [...$filtres, 'page' => 2]))->assertOk()
            ->assertSee(route('activites.show', $fiche), false)->assertSee(route('activites.edit', $fiche), false);

        $this->get(route('activites.index', ['pays' => 'Vietnam']))->assertOk()
            ->assertSee(route('activites.show', $ficheVietnam), false)
            ->assertDontSee(route('activites.show', $fiche), false);
    }

    public function test_deleting_a_sheet_removes_its_entries_and_keeps_the_list_filters(): void
    {
        $groupe = $this->groupe('TH-VN-001');
        $fiche = FicheActivites::factory()->for($groupe)->create(['pays' => 'Thaïlande']);
        $entree = EntreeActivite::factory()->for($fiche, 'ficheActivites')->create();
        $autreFiche = FicheActivites::factory()->for($groupe)->create(['pays' => 'Thaïlande']);
        $filtres = ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id, 'pays' => 'Thaïlande'];
        $action = route('activites.destroy', ['fiche' => $fiche, ...$filtres]);

        $this->get(route('activites.index', $filtres))->assertOk()
            ->assertSee('action="'.e($action).'"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('aria-label="Supprimer la fiche · Thaïlande"', false);

        $this->post($action, ['_method' => 'DELETE'])->assertRedirect(route('activites.index', $filtres));

        $this->assertModelMissing($fiche);
        $this->assertModelMissing($entree);
        $this->assertModelExists($autreFiche);
        $this->get(route('activites.index', $filtres))->assertOk()
            ->assertSee('value="Thaïlande" selected>Thaïlande</option>', false)
            ->assertSeeText('La fiche et ses activités ont été supprimées.');
    }

    public function test_remote_requests_require_workspace_access(): void
    {
        $fiche = FicheActivites::factory()->create();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21'])
            ->get(route('activites.index'))->assertForbidden();
        $this->delete(route('activites.destroy', $fiche))->assertForbidden();
        $this->assertModelExists($fiche);
    }

    private function groupe(string $reference): Groupe
    {
        $voyage = Voyage::create(['nom' => 'Voyage test', 'destination' => 'Thaïlande', 'duree_jours' => 8, 'statut' => 'actif']);

        return $voyage->groupes()->create([
            'nom' => 'Groupe test', 'reference' => $reference, 'date_depart' => '2027-08-21', 'date_retour' => '2027-08-28',
        ]);
    }

    /** @return array{voyage_id: string, groupe_id: string, pays: string, categorie: string, nombre_personnes: int, devise: string} */
    private function informations(Groupe $groupe): array
    {
        return [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'pays' => 'Thaïlande',
            'categorie' => 'soiree',
            'nombre_personnes' => 32,
            'devise' => 'THB',
        ];
    }
}
