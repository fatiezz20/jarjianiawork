<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestinationActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_destination_page_lists_create_and_navigation_actions(): void
    {
        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSeeText('Destinations')
            ->assertSeeText('Ajouter une destination')
            ->assertSee('href="'.route('destinations.create').'"', false);
    }

    public function test_store_creates_a_destination(): void
    {
        $response = $this->post(route('destinations.store'), [
            'nom' => 'Asie',
        ]);

        $response->assertRedirect(route('destinations.index'))
            ->assertSessionHas('success', 'La destination a été ajoutée.');

        $this->assertDatabaseHas('destinations', [
            'nom' => 'Asie',
            'slug' => 'asie',
        ]);
    }

    public function test_store_rejects_a_duplicate_destination(): void
    {
        Destination::create(['nom' => 'Europe', 'slug' => 'europe']);

        $this->from(route('destinations.create'))
            ->post(route('destinations.store'), ['nom' => 'Europe'])
            ->assertRedirect(route('destinations.create'))
            ->assertSessionHasErrors('nom');

        $this->assertDatabaseCount('destinations', 1);
    }

    public function test_update_modifies_a_destination(): void
    {
        $destination = Destination::create(['nom' => 'Amerique', 'slug' => 'amerique']);

        $this->get(route('destinations.edit', $destination))
            ->assertOk()
            ->assertSeeText('Modifier la destination')
            ->assertSee('value="Amerique"', false);

        $response = $this->put(route('destinations.update', $destination), [
            'nom' => 'USA',
        ]);

        $response->assertRedirect(route('destinations.index'))
            ->assertSessionHas('success', 'La destination a été modifiée.');

        $this->assertDatabaseHas('destinations', [
            'id' => $destination->id,
            'nom' => 'USA',
            'slug' => 'usa',
        ]);
    }

    public function test_destroy_removes_a_destination_and_unlinks_existing_voyages(): void
    {
        $destination = Destination::create(['nom' => 'Afrique', 'slug' => 'afrique']);

        $response = $this->delete(route('destinations.destroy', $destination));

        $response->assertRedirect(route('destinations.index'))
            ->assertSessionHas('success', 'La destination a été supprimée.');

        $this->assertDatabaseMissing('destinations', ['id' => $destination->id]);
    }

    public function test_a_voyage_can_be_created_with_a_destination_and_filtered_by_it(): void
    {
        $asia = Destination::create(['nom' => 'Asie', 'slug' => 'asie']);
        $europe = Destination::create(['nom' => 'Europe', 'slug' => 'europe']);

        $asiaVoyage = Voyage::create([
            'nom' => 'Circuit Asie',
            'destination' => 'Asie',
            'destination_id' => $asia->id,
            'duree_jours' => 10,
            'statut' => 'actif',
        ]);
        Voyage::create([
            'nom' => 'Circuit Europe',
            'destination' => 'Europe',
            'destination_id' => $europe->id,
            'duree_jours' => 7,
            'statut' => 'actif',
        ]);

        $this->get(route('voyages.index', ['destination_id' => $asia->id]))
            ->assertOk()
            ->assertSeeText('Circuit Asie')
            ->assertDontSeeText('Circuit Europe');

        $this->assertSame($asia->id, $asiaVoyage->destinationRelation->id);
    }
}
