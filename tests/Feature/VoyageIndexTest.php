<?php

namespace Tests\Feature;

use App\Models\Voyage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoyageIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_voyages_page_displays_saved_voyages(): void
    {
        $voyage = Voyage::create([
            'nom' => 'Circuit Atlas',
            'destination' => 'Maroc',
            'duree_jours' => 7,
            'programme_pdf_path' => 'programmes/atlas.pdf',
            'statut' => 'actif',
        ]);

        $response = $this->get(route('voyages.index'));

        $response->assertOk()
            ->assertSeeTextInOrder(['Circuit Atlas', 'Maroc', '7 jours', 'actif'])
            ->assertSeeText('Liste des voyages')
            ->assertSee(route('voyages.create'), false)
            ->assertSeeText('Ajouter un voyage')
            ->assertSee('<span class="material-symbols-rounded" aria-hidden="true">edit</span>', false)
            ->assertSee('<span class="material-symbols-rounded" aria-hidden="true">delete</span>', false)
            ->assertSee('<span class="material-symbols-rounded" aria-hidden="true">picture_as_pdf</span>', false)
            ->assertSee('aria-label="Modifier Circuit Atlas"', false)
            ->assertSee('aria-label="Supprimer Circuit Atlas"', false)
            ->assertSee(route('voyages.edit', $voyage), false)
            ->assertSee(route('voyages.programme', $voyage), false)
            ->assertSee(route('voyages.destroy', $voyage), false);
    }

    public function test_voyages_page_shows_an_empty_state_when_no_voyage_exists(): void
    {
        $response = $this->get(route('voyages.index'));

        $response->assertOk()
            ->assertSeeText('Aucun voyage pour le moment')
            ->assertSeeText('0 voyages');
    }
}
