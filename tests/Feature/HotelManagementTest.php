<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\TarifHotel;
use App\Models\Voyage;
use App\Models\VoyageHotel;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HotelManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_is_linked_in_the_menu_and_shows_an_empty_state(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('hotels.index'), false);

        $this->get(route('hotels.index'))
            ->assertOk()
            ->assertSeeText('Gestion des hôtels')
            ->assertSeeText('Aucun tarif hôtelier à afficher');

        $this->get(route('hotels.tarifs.create'))
            ->assertOk()
            ->assertSeeText('Créez un voyage pour y associer un hôtel.');
    }

    public function test_creating_a_hotel_saves_unit_prices_and_displays_calculated_stay_amounts(): void
    {
        $voyage = $this->voyage('Azerbaïdjan');
        $this->get(route('hotels.tarifs.create', ['voyage_id' => $voyage->id]))
            ->assertOk()
            ->assertSeeText('Ajouter un hôtel')
            ->assertSee('x-data="hotelTarifForm(', false)
            ->assertSeeText('Par personne pour le séjour');

        $this->post(route('hotels.tarifs.store'), $this->tarifData([
            'voyage_id' => $voyage->id,
            'hotel_mode' => 'nouveau',
            'hotel' => [
                'nom' => 'Will Hotel',
                'ville' => 'Baku',
                'etoiles' => 4,
                'google_maps_url' => 'https://maps.google.com/?q=Baku',
            ],
            'prix_nuit_triple' => '95,00',
            'prix_enfant_0_6' => '0',
            'prix_enfant_6_11' => '41.30',
            'prix_enfant_11_plus' => '',
            'taxe' => '2.15',
            'unite_taxe' => 'Par personne et par nuit',
            'devise' => 'eur',
            'notes' => 'Petit-déjeuner inclus',
        ]))->assertRedirect(route('hotels.index', ['voyage_id' => $voyage->id, 'saison' => 'haute']));

        $hotel = Hotel::query()->sole();
        $sejour = $voyage->voyageHotels()->sole();
        $tarif = $sejour->tarifs()->sole();
        $this->assertTrue(Str::isUuid($hotel->id));
        $this->assertTrue(Str::isUuid($sejour->id));
        $this->assertTrue(Str::isUuid($tarif->id));
        $this->assertSame($hotel->id, $voyage->hotels()->sole()->id);
        $this->assertSame($voyage->id, $hotel->voyages()->sole()->id);
        $this->assertSame($hotel->id, $tarif->voyageHotel->hotel->id);
        $this->assertSame('95.00', $tarif->prix_nuit_triple);
        $this->assertSame('60.00', $tarif->prix_nuit_double);
        $this->assertSame('55.00', $tarif->prix_nuit_single);
        $this->assertSame('0.00', $tarif->prix_enfant_0_6);
        $this->assertNull($tarif->prix_enfant_11_plus);

        $this->get(route('hotels.index', ['voyage_id' => $voyage->id]))
            ->assertOk()
            ->assertSeeText('Will Hotel')
            ->assertSeeText('Baku')
            ->assertSeeTextInOrder(['158,33 EUR', '150,00 EUR', '275,00 EUR'])
            ->assertDontSeeText(['Étoiles', 'Localisation', 'Validité', 'Enfant 0–6 ans', 'Enfant 6–11 ans', 'Enfant 11 ans et plus', 'Taxe', 'Notes'])
            ->assertDontSeeText(['4 ★', '41,30 EUR', '2,15 EUR', 'Petit-déjeuner inclus', '01/06/2027'])
            ->assertSee('aria-label="Pagination des tarifs hôteliers"', false)
            ->assertSee('aria-label="Voir le tarif de Will Hotel" title="Voir le tarif"', false)
            ->assertSee('aria-hidden="true">visibility</span>', false)
            ->assertDontSee('https://maps.google.com/?q=Baku', false);

        $this->get(route('hotels.tarifs.show', $tarif))
            ->assertOk()
            ->assertSeeText('Détail du tarif')
            ->assertSeeText('Will Hotel · Azerbaïdjan')
            ->assertSeeText('01/06/2027 – 31/08/2027')
            ->assertSee('https://maps.google.com/?q=Baku', false)
            ->assertSeeTextInOrder(['95,00 EUR', '158,33 EUR', '60,00 EUR', '150,00 EUR', '55,00 EUR', '275,00 EUR'])
            ->assertSeeTextInOrder([
                'Étoiles', '4 ★', 'Localisation', 'Ouvrir Google Maps',
                'Enfant 0–6 ans', '0,00 EUR', 'Enfant 6–11 ans', '41,30 EUR',
                'Enfant 11 ans et plus', '—', 'Taxe', '2,15 EUR · Par personne et par nuit',
                'Notes et conditions', 'Petit-déjeuner inclus',
            ]);

        $this->get(route('hotels.show', $hotel))
            ->assertOk()
            ->assertSeeText('Séjours')
            ->assertSeeText('5 nuits')
            ->assertSee(route('hotels.tarifs.create', ['sejour' => $sejour->id]), false);
    }

    public function test_reusing_an_hotel_preserves_separate_periods_and_stays(): void
    {
        $sejour = VoyageHotel::factory()->create();
        $haute = TarifHotel::factory()->for($sejour, 'voyageHotel')->create();
        $secondVoyage = $this->voyage('Circuit littoral');
        $existingHotel = ['hotel_mode' => 'existant', 'hotel_id' => $sejour->hotel_id];

        $this->get(route('hotels.tarifs.create', ['sejour' => $sejour->id]))
            ->assertOk()
            ->assertSeeText('Ajouter une période tarifaire')
            ->assertSee('value="'.$sejour->hotel_id.'" selected', false)
            ->assertSee('value="5" x-model="nuits"', false);

        $this->post(route('hotels.tarifs.store'), $this->tarifData($existingHotel + [
            'voyage_id' => $sejour->voyage_id,
            'saison' => 'basse',
            'date_debut' => '2027-11-01',
            'date_fin' => '2027-11-30',
            'prix_nuit_double' => '42.00',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->post(route('hotels.tarifs.store'), $this->tarifData($existingHotel + [
            'voyage_id' => $secondVoyage->id,
            'nombre_nuits' => 3,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('hotels', 1);
        $this->assertDatabaseCount('voyage_hotels', 2);
        $this->assertDatabaseCount('tarifs_hotels', 3);
        $this->assertSame(5, $sejour->fresh()->nombre_nuits);
        $this->assertSame('60.00', $haute->fresh()->prix_nuit_double);
        $this->assertDatabaseHas('tarifs_hotels', ['voyage_hotel_id' => $sejour->id, 'saison' => 'basse', 'prix_nuit_double' => '42.00']);
        $this->assertSame(3, $secondVoyage->voyageHotels()->sole()->nombre_nuits);
    }

    public function test_the_table_filters_by_voyage_season_and_overlapping_validity(): void
    {
        $sejour = VoyageHotel::factory()->create();
        $matching = TarifHotel::factory()->for($sejour, 'voyageHotel')->create();
        $outside = TarifHotel::factory()->for($sejour, 'voyageHotel')->create([
            'date_debut' => '2027-09-01', 'date_fin' => '2027-09-10',
        ]);
        $otherSeason = TarifHotel::factory()->for($sejour, 'voyageHotel')->create(['saison' => 'basse']);
        $otherVoyage = TarifHotel::factory()->create();

        $this->get(route('hotels.index', [
            'voyage_id' => $sejour->voyage_id,
            'saison' => 'haute',
            'date_debut' => '2027-08-31',
            'date_fin' => '2027-08-31',
        ]))->assertOk()
            ->assertSee(route('hotels.tarifs.edit', $matching), false)
            ->assertDontSee(route('hotels.tarifs.edit', $outside), false)
            ->assertDontSee(route('hotels.tarifs.edit', $otherSeason), false)
            ->assertDontSee(route('hotels.tarifs.edit', $otherVoyage), false);

        $this->get(route('hotels.index', ['voyage_id' => $sejour->voyage_id, 'saison' => 'basse']))
            ->assertOk()
            ->assertSee(route('hotels.tarifs.edit', $otherSeason), false)
            ->assertDontSee(route('hotels.tarifs.edit', $matching), false);
    }

    public function test_hotel_tariffs_are_paginated_and_page_links_keep_filters(): void
    {
        $sejour = VoyageHotel::factory()->create();
        $tarifs = TarifHotel::factory()->for($sejour, 'voyageHotel')->count(11)
            ->sequence(fn (Sequence $sequence): array => ['date_debut' => sprintf('2027-06-%02d', $sequence->index + 1)])
            ->create();
        $filtres = ['voyage_id' => $sejour->voyage_id, 'saison' => 'haute', 'date_debut' => '2027-06-10', 'date_fin' => '2027-06-11'];
        $premierePage = route('hotels.index', $filtres + ['page' => 1]);
        $deuxiemePage = route('hotels.index', $filtres + ['page' => 2]);
        $detailDepuisListe = route('hotels.tarifs.show', ['tarif' => $tarifs->last(), 'page' => 2] + $filtres);
        $deuxiemePageHotel = route('hotels.show', ['hotel' => $sejour->hotel_id, 'page' => 2]);
        $detailDepuisHotel = route('hotels.tarifs.show', ['tarif' => $tarifs->last(), 'page' => 2, 'origine' => 'fiche']);

        $this->get(route('hotels.index', $filtres))
            ->assertOk()
            ->assertSeeText('1–10 sur 11 tarifs')
            ->assertSee('rel="next" href="'.e($deuxiemePage).'"', false)
            ->assertDontSee(route('hotels.tarifs.edit', $tarifs->last()), false);

        $this->get($deuxiemePage)
            ->assertOk()
            ->assertSeeText('11 sur 11 tarifs')
            ->assertSee('rel="prev" href="'.e($premierePage).'"', false)
            ->assertSee('href="'.e($detailDepuisListe).'"', false)
            ->assertSee(route('hotels.tarifs.edit', $tarifs->last()), false);

        $this->get($detailDepuisListe)
            ->assertOk()
            ->assertSeeText('Aucune note renseignée.')
            ->assertSee('href="'.e($deuxiemePage).'">Retour au tableau', false);

        $this->get($deuxiemePageHotel)
            ->assertOk()
            ->assertSeeText('11 sur 11 tarifs')
            ->assertSee('href="'.e($detailDepuisHotel).'"', false);

        $this->get($detailDepuisHotel)
            ->assertOk()
            ->assertSee('href="'.e($deuxiemePageHotel).'">Retour au tableau', false);

        $this->get(route('hotels.index', $filtres + ['page' => 99]))
            ->assertOk()
            ->assertSeeText('Revenir à la première page')
            ->assertSee('href="'.e($premierePage).'"', false);
    }

    public function test_updating_nights_recalculates_all_periods_for_the_stay(): void
    {
        $sejour = VoyageHotel::factory()->create();
        $haute = TarifHotel::factory()->for($sejour, 'voyageHotel')->create();
        $basse = TarifHotel::factory()->for($sejour, 'voyageHotel')->create(['saison' => 'basse', 'prix_nuit_double' => '40.00']);

        $this->get(route('hotels.tarifs.edit', $haute))
            ->assertOk()
            ->assertSeeText('Modifier la période tarifaire')
            ->assertSeeText('158,33 EUR');

        $this->put(route('hotels.tarifs.update', $haute), $this->tarifData([
            'nombre_nuits' => 3,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(3, $sejour->fresh()->nombre_nuits);
        $this->assertSame('95.00', $haute->fresh()->prixSejourParPersonne()['prix_nuit_triple']);
        $this->assertSame('60.00', $basse->fresh()->prixSejourParPersonne()['prix_nuit_double']);
        $this->assertSame('40.00', $basse->fresh()->prix_nuit_double);
    }

    public function test_invalid_inputs_report_errors_without_creating_a_hotel_or_rate(): void
    {
        $this->from(route('hotels.tarifs.create'))->post(route('hotels.tarifs.store'), $this->tarifData([
            'voyage_id' => (string) Str::uuid(),
            'hotel_mode' => 'nouveau',
            'hotel' => ['nom' => '', 'ville' => '', 'google_maps_url' => 'ftp://example.test/map'],
            'saison' => 'ete',
            'date_fin' => '2027-05-31',
            'nombre_nuits' => 0,
            'prix_nuit_triple' => '1.123',
            'prix_enfant_0_6' => '-1',
            'devise' => 'EU4',
        ]))->assertRedirect(route('hotels.tarifs.create'))
            ->assertSessionHasErrors([
                'voyage_id', 'hotel.nom', 'hotel.ville', 'hotel.google_maps_url', 'saison', 'date_fin',
                'nombre_nuits', 'prix_nuit_triple', 'prix_enfant_0_6', 'devise',
            ]);

        $this->assertDatabaseCount('hotels', 0);
        $this->assertDatabaseCount('tarifs_hotels', 0);
    }

    public function test_the_same_hotel_with_no_country_cannot_be_created_twice(): void
    {
        $voyage = $this->voyage('Circuit Montagne');
        Hotel::factory()->create(['nom' => 'Hôtel Atlas', 'ville' => 'Ifrane', 'pays' => null]);

        $this->from(route('hotels.tarifs.create'))->post(route('hotels.tarifs.store'), $this->tarifData([
            'voyage_id' => $voyage->id,
            'hotel_mode' => 'nouveau',
            'hotel' => ['nom' => 'Hôtel Atlas', 'ville' => 'Ifrane'],
        ]))->assertSessionHasErrors('hotel.nom');

        $this->assertDatabaseCount('hotels', 1);
        $this->assertDatabaseCount('voyage_hotels', 0);
    }

    public function test_a_duplicate_period_does_not_change_the_stay(): void
    {
        $sejour = VoyageHotel::factory()->create();
        TarifHotel::factory()->for($sejour, 'voyageHotel')->create();

        $this->from(route('hotels.tarifs.create', ['sejour' => $sejour->id]))
            ->post(route('hotels.tarifs.store'), $this->tarifData([
                'voyage_id' => $sejour->voyage_id,
                'hotel_mode' => 'existant',
                'hotel_id' => $sejour->hotel_id,
                'nombre_nuits' => 3,
            ]))->assertSessionHasErrors('date_fin');

        $this->assertDatabaseCount('tarifs_hotels', 1);
        $this->assertSame(5, $sejour->fresh()->nombre_nuits);
    }

    public function test_deleting_one_period_keeps_the_hotel_and_other_periods(): void
    {
        $sejour = VoyageHotel::factory()->create();
        $haute = TarifHotel::factory()->for($sejour, 'voyageHotel')->create();
        $basse = TarifHotel::factory()->for($sejour, 'voyageHotel')->create(['saison' => 'basse']);

        $this->delete(route('hotels.tarifs.destroy', $haute))
            ->assertRedirect(route('hotels.show', $sejour->hotel_id));

        $this->assertModelMissing($haute);
        $this->assertModelExists($basse);
        $this->assertModelExists($sejour->hotel);
        $this->assertModelExists($sejour);
    }

    public function test_hotel_details_can_be_edited_and_archived_without_erasing_rates(): void
    {
        $tarif = TarifHotel::factory()->create();
        $hotel = $tarif->voyageHotel->hotel;

        $this->get(route('hotels.edit', $hotel))->assertOk()->assertSeeText('Modifier la fiche de l’hôtel');
        $this->put(route('hotels.update', $hotel), [
            'nom' => 'Hôtel mis à jour', 'ville' => 'Rabat', 'etoiles' => 5,
        ])->assertSessionHasNoErrors()->assertRedirect(route('hotels.show', $hotel));
        $this->assertDatabaseHas('hotels', ['id' => $hotel->id, 'nom' => 'Hôtel mis à jour', 'etoiles' => 5]);

        $this->delete(route('hotels.destroy', $hotel))->assertRedirect(route('hotels.index'));

        $this->assertSoftDeleted($hotel);
        $this->assertModelExists($tarif);
        $this->get(route('hotels.index'))->assertOk()->assertDontSeeText('Hôtel mis à jour');
        $this->get(route('hotels.tarifs.show', $tarif))->assertNotFound();
        $this->get(route('hotels.tarifs.edit', $tarif))->assertNotFound();
    }

    public function test_decimal_rounding_is_in_cents_for_the_stay(): void
    {
        $sejour = VoyageHotel::factory()->create(['nombre_nuits' => 1]);
        $tarif = TarifHotel::factory()->for($sejour, 'voyageHotel')->create([
            'prix_nuit_triple' => '0.02',
            'prix_nuit_double' => '0.01',
            'prix_nuit_single' => '9999999999.99',
        ]);

        $this->assertSame([
            'prix_nuit_triple' => '0.01',
            'prix_nuit_double' => '0.01',
            'prix_nuit_single' => '9999999999.99',
        ], $tarif->fresh()->prixSejourParPersonne());
    }

    private function voyage(string $nom): Voyage
    {
        return Voyage::create(['nom' => $nom, 'destination' => 'Maroc', 'duree_jours' => 7, 'statut' => 'actif']);
    }

    private function tarifData(array $overrides = []): array
    {
        return array_replace([
            'saison' => 'haute',
            'date_debut' => '2027-06-01',
            'date_fin' => '2027-08-31',
            'nombre_nuits' => 5,
            'prix_nuit_triple' => '95.00',
            'prix_nuit_double' => '60.00',
            'prix_nuit_single' => '55.00',
            'devise' => 'EUR',
        ], $overrides);
    }
}
