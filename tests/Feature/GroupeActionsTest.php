<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Groupe;
use App\Models\Voyage;
use App\Models\VoyageAgence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupeActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_page_displays_available_trips_for_the_group(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);

        $this->get(route('groupes.create'))
            ->assertOk()
            ->assertSeeText('Ajouter un groupe')
            ->assertSeeText('Circuit Atlas')
            ->assertSee('value="'.$voyage->id.'"', false)
            ->assertSeeText('Agences participantes')
            ->assertSeeText('Statut')
            ->assertSee('value="confirme"', false)
            ->assertSee('value="annule"', false)
            ->assertSee('name="agence_ids[]"', false)
            ->assertSee('value="'.$agence->id.'"', false);
    }

    public function test_create_page_asks_for_a_trip_before_adding_a_group(): void
    {
        $this->get(route('groupes.create'))
            ->assertOk()
            ->assertSeeText('Créez d’abord un voyage avant d’ajouter un groupe.')
            ->assertSee(route('voyages.create'), false);
    }

    public function test_create_page_asks_for_an_agency_before_adding_a_group(): void
    {
        Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);

        $this->get(route('groupes.create'))
            ->assertOk()
            ->assertSeeText('Ajoutez d’abord une agence avant d’ajouter un groupe.')
            ->assertSee(route('agences.create'), false);
    }

    public function test_edit_page_displays_the_groups_saved_values_and_agencies(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);
        $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$agence->id],
            'statut' => 'preparation',
            'nom' => 'Groupe Printemps',
            'reference' => 'GRP-EDIT',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ])->assertRedirect(route('groupes.index'));
        $groupe = Groupe::query()->where('reference', 'GRP-EDIT')->firstOrFail();

        $this->get(route('groupes.edit', $groupe))
            ->assertOk()
            ->assertSeeText('Modifier le groupe')
            ->assertSee(route('groupes.update', $groupe), false)
            ->assertSee('value="Groupe Printemps"', false)
            ->assertSee('value="GRP-EDIT"', false)
            ->assertSee('value="2026-04-10"', false)
            ->assertSee('name="agence_ids[]" value="'.$agence->id.'"', false);
    }

    public function test_store_saves_a_group_and_redirects_to_the_group_list(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);
        $agenceRif = Agence::create([
            'nom' => 'Agence Rif',
            'statut' => 'active',
        ]);

        $response = $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$agence->id, $agenceRif->id],
            'statut' => 'preparation',
            'nom' => 'Groupe Printemps',
            'reference' => 'GRP-2026-02',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
            'capacite' => 18,
            'notes' => 'Départ de Casablanca',
        ]);

        $response->assertRedirect(route('groupes.index'))
            ->assertSessionHas('success', 'Le groupe a été ajouté.');

        $this->assertDatabaseHas('groupes', [
            'voyage_id' => $voyage->id,
            'nom' => 'Groupe Printemps',
            'reference' => 'GRP-2026-02',
            'capacite' => 18,
            'notes' => 'Départ de Casablanca',
            'statut' => 'preparation',
        ]);

        $voyageAgence = VoyageAgence::query()
            ->where('voyage_id', $voyage->id)
            ->where('agence_id', $agence->id)
            ->firstOrFail();
        $voyageAgenceRif = VoyageAgence::query()
            ->where('voyage_id', $voyage->id)
            ->where('agence_id', $agenceRif->id)
            ->firstOrFail();
        $groupe = Groupe::where('reference', 'GRP-2026-02')->firstOrFail();
        $this->assertDatabaseHas('groupe_agences', [
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $voyageAgence->id,
        ]);
        $this->assertDatabaseHas('groupe_agences', [
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $voyageAgenceRif->id,
        ]);
        $this->assertSame('10/04/2026', $groupe->date_depart->format('d/m/Y'));
        $this->assertSame('17/04/2026', $groupe->date_retour->format('d/m/Y'));

        $this->get(route('groupes.index'))
            ->assertOk()
            ->assertSeeText('Groupe Printemps');
    }

    public function test_update_saves_group_changes_and_replaces_its_agencies(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agenceInitiale = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);
        $nouvelleAgence = Agence::create([
            'nom' => 'Agence Rif',
            'statut' => 'active',
        ]);
        $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$agenceInitiale->id],
            'statut' => 'preparation',
            'nom' => 'Groupe initial',
            'reference' => 'GRP-UPDATE',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ])->assertRedirect(route('groupes.index'));
        $groupe = Groupe::query()->where('reference', 'GRP-UPDATE')->firstOrFail();

        $response = $this->put(route('groupes.update', $groupe), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$nouvelleAgence->id],
            'statut' => 'annule',
            'nom' => 'Groupe modifié',
            'reference' => 'GRP-UPDATE',
            'date_depart' => '2026-05-10',
            'date_retour' => '2026-05-17',
            'capacite' => 24,
            'notes' => 'Départ de Rabat',
        ]);

        $response->assertRedirect(route('groupes.index'))
            ->assertSessionHas('success', 'Le groupe a été modifié.');
        $this->assertDatabaseHas('groupes', [
            'id' => $groupe->id,
            'nom' => 'Groupe modifié',
            'reference' => 'GRP-UPDATE',
            'capacite' => 24,
            'notes' => 'Départ de Rabat',
            'statut' => 'annule',
        ]);

        $ancienneVoyageAgence = VoyageAgence::query()
            ->where('voyage_id', $voyage->id)
            ->where('agence_id', $agenceInitiale->id)
            ->firstOrFail();
        $nouvelleVoyageAgence = VoyageAgence::query()
            ->where('voyage_id', $voyage->id)
            ->where('agence_id', $nouvelleAgence->id)
            ->firstOrFail();
        $this->assertDatabaseMissing('groupe_agences', [
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $ancienneVoyageAgence->id,
        ]);
        $this->assertDatabaseHas('groupe_agences', [
            'groupe_id' => $groupe->id,
            'voyage_agence_id' => $nouvelleVoyageAgence->id,
        ]);
    }

    public function test_destroy_soft_deletes_a_group_and_redirects_to_the_list(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);
        $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => [$agence->id],
            'statut' => 'preparation',
            'nom' => 'Groupe à supprimer',
            'reference' => 'GRP-DELETE',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ])->assertRedirect(route('groupes.index'));
        $groupe = Groupe::query()->where('reference', 'GRP-DELETE')->firstOrFail();

        $this->delete(route('groupes.destroy', $groupe))
            ->assertRedirect(route('groupes.index'))
            ->assertSessionHas('success', 'Le groupe a été supprimé.');

        $this->assertSoftDeleted($groupe);
        $this->get(route('groupes.index'))
            ->assertOk()
            ->assertDontSeeText('Groupe à supprimer');
    }

    public function test_store_reuses_the_trip_agency_for_multiple_groups(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);

        foreach ([
            ['nom' => 'Groupe Printemps', 'reference' => 'GRP-PRINTEMPS'],
            ['nom' => 'Groupe Été', 'reference' => 'GRP-ETE'],
        ] as $groupData) {
            $this->post(route('groupes.store'), [
                'voyage_id' => $voyage->id,
                'agence_ids' => [$agence->id],
                'statut' => 'preparation',
                'date_depart' => '2026-04-10',
                'date_retour' => '2026-04-17',
                ...$groupData,
            ])->assertRedirect(route('groupes.index'));
        }

        $this->assertDatabaseCount('voyage_agences', 1);
        $this->assertDatabaseCount('groupe_agences', 2);
    }

    public function test_store_rejects_an_unknown_trip_and_return_before_departure(): void
    {
        $response = $this->from(route('groupes.create'))
            ->post(route('groupes.store'), [
                'voyage_id' => '00000000-0000-0000-0000-000000000000',
                'nom' => 'Groupe invalide',
                'reference' => 'GRP-INVALID',
                'date_depart' => '2026-04-17',
                'date_retour' => '2026-04-10',
            ]);

        $response->assertRedirect(route('groupes.create'))
            ->assertSessionHasErrors(['voyage_id', 'date_retour', 'agence_ids']);

        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_store_rejects_an_unknown_agency_without_creating_a_group(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);

        $response = $this->from(route('groupes.create'))
            ->post(route('groupes.store'), [
                'voyage_id' => $voyage->id,
                'agence_ids' => ['00000000-0000-0000-0000-000000000000'],
                'statut' => 'preparation',
                'nom' => 'Groupe invalide',
                'reference' => 'GRP-INVALID-AGENCE',
                'date_depart' => '2026-04-10',
                'date_retour' => '2026-04-17',
            ]);

        $response->assertRedirect(route('groupes.create'))
            ->assertSessionHasErrors('agence_ids.0');

        $this->assertDatabaseCount('groupes', 0);
        $this->assertDatabaseCount('voyage_agences', 0);
    }

    public function test_store_rejects_an_unsupported_group_status(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);

        $response = $this->from(route('groupes.create'))
            ->post(route('groupes.store'), [
                'voyage_id' => $voyage->id,
                'agence_ids' => [$agence->id],
                'statut' => 'en_cours',
                'nom' => 'Groupe invalide',
                'reference' => 'GRP-STATUS-INVALID',
                'date_depart' => '2026-04-10',
                'date_retour' => '2026-04-17',
            ]);

        $response->assertRedirect(route('groupes.create'))
            ->assertSessionHasErrors('statut');

        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_store_rejects_the_same_agency_selected_more_than_once(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agence = Agence::create([
            'nom' => 'Agence Atlas',
            'statut' => 'active',
        ]);

        $response = $this->from(route('groupes.create'))
            ->post(route('groupes.store'), [
                'voyage_id' => $voyage->id,
                'agence_ids' => [$agence->id, $agence->id],
                'statut' => 'preparation',
                'nom' => 'Groupe invalide',
                'reference' => 'GRP-AGENCE-DUPLIQUEE',
                'date_depart' => '2026-04-10',
                'date_retour' => '2026-04-17',
            ]);

        $response->assertRedirect(route('groupes.create'))
            ->assertSessionHasErrors('agence_ids.1');

        $this->assertDatabaseCount('groupes', 0);
    }

    public function test_store_rejects_more_than_five_agencies_without_creating_a_group(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agences = collect(range(1, 6))->map(fn (int $number): Agence => Agence::create([
            'nom' => "Agence {$number}",
            'statut' => 'active',
        ]));

        $response = $this->from(route('groupes.create'))
            ->post(route('groupes.store'), [
                'voyage_id' => $voyage->id,
                'agence_ids' => $agences->pluck('id')->all(),
                'statut' => 'preparation',
                'nom' => 'Groupe trop chargé',
                'reference' => 'GRP-TROP-AGENCES',
                'date_depart' => '2026-04-10',
                'date_retour' => '2026-04-17',
            ]);

        $response->assertRedirect(route('groupes.create'))
            ->assertSessionHasErrors('agence_ids');

        $this->assertDatabaseCount('groupes', 0);
        $this->assertDatabaseCount('voyage_agences', 0);
    }

    public function test_store_accepts_five_agencies_for_one_group(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        $agences = collect(range(1, 5))->map(fn (int $number): Agence => Agence::create([
            'nom' => "Agence {$number}",
            'statut' => 'active',
        ]));

        $this->post(route('groupes.store'), [
            'voyage_id' => $voyage->id,
            'agence_ids' => $agences->pluck('id')->all(),
            'statut' => 'preparation',
            'nom' => 'Groupe cinq agences',
            'reference' => 'GRP-CINQ-AGENCES',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ])->assertRedirect(route('groupes.index'))
            ->assertSessionHas('success', 'Le groupe a été ajouté.');

        $this->assertDatabaseCount('groupe_agences', 5);
    }

    public function test_store_rejects_a_duplicate_group_reference(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);
        Groupe::create([
            'voyage_id' => $voyage->id,
            'nom' => 'Groupe existant',
            'reference' => 'GRP-UNIQUE',
            'date_depart' => '2026-04-10',
            'date_retour' => '2026-04-17',
        ]);

        $response = $this->from(route('groupes.create'))
            ->post(route('groupes.store'), [
                'voyage_id' => $voyage->id,
                'nom' => 'Deuxième groupe',
                'reference' => 'GRP-UNIQUE',
                'date_depart' => '2026-05-10',
                'date_retour' => '2026-05-17',
            ]);

        $response->assertRedirect(route('groupes.create'))
            ->assertSessionHasErrors('reference');

        $this->assertDatabaseCount('groupes', 1);
    }
}
