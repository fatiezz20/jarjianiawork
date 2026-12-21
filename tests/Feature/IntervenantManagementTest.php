<?php

namespace Tests\Feature;

use App\Models\Groupe;
use App\Models\Intervenant;
use App\Models\Transport;
use App\Models\TransportZone;
use App\Models\Voyage;
use Tests\TestCase;

class IntervenantManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
    }

    public function test_guides_are_accessible_from_services_and_the_form_groups_transports_by_real_group(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $autreGroupe = $this->groupe('Groupe Rif', 'GR-RIF');
        $transport = Transport::factory()->for($groupe)->create();
        $autreTransport = Transport::factory()->for($autreGroupe)->create();
        TransportZone::factory()->for($transport)->create(['pays' => 'Malaisie', 'ville' => 'Kuala Lumpur']);
        TransportZone::factory()->for($autreTransport)->create(['pays' => 'Singapour', 'ville' => 'Changi']);

        $this->get(route('dashboard'))->assertOk()->assertSee(route('intervenants.index'), false)
            ->assertSeeText('Guides & Accompagnateurs');
        $this->get(route('intervenants.index'))->assertOk()->assertSee(route('intervenants.create'), false);
        $this->get(route('intervenants.create', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]))
            ->assertOk()
            ->assertSeeText('Ajouter un intervenant')
            ->assertViewHas('transportsParGroupe', fn ($transports): bool => collect(collect($transports)->get($groupe->id))->pluck('id')->all() === [$transport->id]
                && collect(collect($transports)->get($autreGroupe->id))->pluck('id')->all() === [$autreTransport->id]);
    }

    public function test_a_transport_guide_can_be_saved_as_included_in_the_transport_price(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $transport = Transport::factory()->for($groupe)->create();
        TransportZone::factory()->for($transport)->create(['pays' => 'Malaisie', 'ville' => 'Kuala Lumpur']);

        $reponse = $this->post(route('intervenants.store'), [
            ...$this->guide($groupe),
            'origine' => 'transport',
            'transport_id' => $transport->id,
            'mode_tarification' => 'inclus',
        ]);

        $intervenant = Intervenant::query()->sole();
        $reponse->assertSessionHasNoErrors()->assertRedirect(route('intervenants.show', $intervenant));
        $this->assertSame($groupe->id, $intervenant->groupe_id);
        $this->assertSame($transport->id, $intervenant->transport_id);
        $this->assertSame('inclus', $intervenant->mode_tarification);
        $this->assertNull($intervenant->prix);
        $this->assertNull($intervenant->nombre_jours);
        $this->get(route('intervenants.show', $intervenant))->assertOk()
            ->assertSeeText('Siti Rahman')->assertSeeText('Inclus dans le transport');
    }

    public function test_a_transport_from_another_group_cannot_be_assigned_to_a_guide(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $autreTransport = Transport::factory()->create();

        $this->post(route('intervenants.store'), [
            ...$this->guide($groupe),
            'origine' => 'transport',
            'transport_id' => $autreTransport->id,
            'mode_tarification' => 'inclus',
        ])->assertInvalid(['transport_id']);

        $this->assertDatabaseEmpty('intervenants');
    }

    public function test_a_guide_daily_rate_can_be_added_later_for_a_subset_of_the_service_dates(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $donnees = $this->guide($groupe);

        $creation = $this->post(route('intervenants.store'), $donnees);

        $intervenant = Intervenant::query()->sole();
        $creation->assertSessionHasNoErrors()->assertRedirect(route('intervenants.show', $intervenant));
        $this->assertSame(3, $intervenant->nombre_jours);
        $this->assertNull($intervenant->prix);
        $this->get(route('intervenants.show', $intervenant))->assertOk()->assertSeeText('En attente');
        $this->get(route('intervenants.edit', $intervenant))->assertOk()->assertSee('Siti Rahman');

        $this->put(route('intervenants.update', $intervenant), [
            ...$donnees,
            'nombre_jours' => 2,
            'prix' => '87.35',
            'devise' => 'MYR',
        ])->assertSessionHasNoErrors()->assertRedirect(route('intervenants.show', $intervenant));

        $intervenant->refresh();
        $this->assertSame(2, $intervenant->nombre_jours);
        $this->assertSame('87.35', $intervenant->prix);
        $this->get(route('intervenants.show', $intervenant))->assertOk()->assertSeeText('174,70 MYR');
    }

    public function test_a_guide_saves_programme_day_prices_and_extra_visits_for_the_service_period(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $groupe->update([
            'programme_titre' => 'Séjour en Malaisie',
            'programme_date_debut' => '2027-08-21',
            'programme_date_fin' => '2027-08-23',
            'programme_jours' => [
                '2027-08-21' => [
                    'titre' => 'Découverte de Kuala Lumpur',
                    'trajets' => 'Bukit Bintang → Marché central',
                    'description' => 'Découverte du centre historique à pied',
                    'trajets_extra' => [['trajet' => 'Visite du musée textile', 'inclus' => false]],
                ],
                '2027-08-22' => ['titre' => 'Visite de Putrajaya'],
                '2027-08-23' => ['titre' => 'Transfert vers Malacca'],
            ],
        ]);
        $cleExtra = hash('sha256', implode("\0", ['2027-08-21', 'Visite du musée textile', 0]));

        $this->get(route('intervenants.create', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]))
            ->assertOk()
            ->assertViewHas('programmesParGroupe', fn ($programmes): bool => collect($programmes[$groupe->id] ?? [])->pluck('date')->all() === ['2027-08-21', '2027-08-22', '2027-08-23']);

        $reponse = $this->post(route('intervenants.store'), [
            ...$this->guide($groupe),
            'date_fin' => '2027-08-22',
            'devise' => 'MYR',
            'tarification_programme' => '1',
            'prix_programme_json' => json_encode([
                '2027-08-21' => ['prix' => '85,50', 'extras' => [$cleExtra => '30.25']],
                '2027-08-22' => ['prix' => '120.25'],
            ], JSON_THROW_ON_ERROR),
        ]);

        $reponse->assertSessionHasNoErrors();
        $intervenant = Intervenant::query()->sole();
        $reponse->assertRedirect(route('intervenants.show', $intervenant));
        $this->assertNull($intervenant->prix);
        $this->assertSame(2, $intervenant->nombre_jours);
        $this->assertSame(['2027-08-21', '2027-08-22'], array_column($intervenant->tarifs_programme, 'date'));
        $this->assertSame('85.50', $intervenant->tarifs_programme[0]['prix']);
        $this->assertSame('30.25', $intervenant->tarifs_programme[0]['trajets_extra'][$cleExtra]['prix']);

        $this->get(route('intervenants.show', $intervenant))->assertOk()
            ->assertSeeText('Découverte de Kuala Lumpur')
            ->assertSeeText('Découverte du centre historique à pied')
            ->assertSeeText('Visite du musée textile')
            ->assertSeeText('236,00 MYR')
            ->assertDontSeeText('Transfert vers Malacca');
        $this->get(route('intervenants.edit', $intervenant))->assertOk()
            ->assertSee('prix_programme_json', false)
            ->assertSee('85.50')
            ->assertSee('30.25');
    }

    public function test_an_accompanier_can_complete_an_incomplete_programme_rate_later(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $groupe->update([
            'programme_titre' => 'Séjour en Malaisie',
            'programme_date_fin' => '2027-08-22',
            'programme_jours' => [
                '2027-08-21' => ['titre' => 'Découverte de Kuala Lumpur'],
                '2027-08-22' => ['titre' => 'Visite de Putrajaya'],
            ],
        ]);
        $donnees = [
            ...$this->guide($groupe),
            'type' => 'accompagnateur',
            'devise' => 'MYR',
            'tarification_programme' => '1',
        ];

        $creation = $this->post(route('intervenants.store'), [
            ...$donnees,
            'prix_programme' => ['2027-08-21' => ['prix' => '90.50']],
        ]);

        $creation->assertSessionHasNoErrors();
        $intervenant = Intervenant::query()->sole();
        $creation->assertRedirect(route('intervenants.show', $intervenant));
        $this->assertNull($intervenant->tarifs_programme[1]['prix']);
        $this->get(route('intervenants.show', $intervenant))->assertOk()->assertSeeText('90,50 MYR · Provisoire');

        $this->put(route('intervenants.update', $intervenant), [
            ...$donnees,
            'prix_programme' => [
                '2027-08-21' => ['prix' => '90.50'],
                '2027-08-22' => ['prix' => '0.00'],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('intervenants.show', $intervenant));

        $this->assertSame('0.00', $intervenant->fresh()->tarifs_programme[1]['prix']);
        $this->get(route('intervenants.show', $intervenant))->assertOk()
            ->assertSeeText('90,50 MYR')
            ->assertDontSeeText('Provisoire');
    }

    public function test_programme_extra_rates_cannot_use_an_extra_visit_from_another_group(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');
        $autreGroupe = $this->groupe('Groupe Rif', 'GR-RIF');
        $groupe->update([
            'programme_titre' => 'Programme Atlas',
            'programme_jours' => ['2027-08-21' => ['titre' => 'Découverte de Kuala Lumpur']],
        ]);
        $autreGroupe->update([
            'programme_titre' => 'Programme Rif',
            'programme_jours' => ['2027-08-21' => ['trajets_extra' => [['trajet' => 'Découverte de Changi', 'inclus' => false]]]],
        ]);
        $cleExtra = hash('sha256', implode("\0", ['2027-08-21', 'Découverte de Changi', 0]));

        $this->post(route('intervenants.store'), [
            ...$this->guide($groupe),
            'devise' => 'MYR',
            'tarification_programme' => '1',
            'prix_programme' => ['2027-08-21' => ['extras' => [$cleExtra => '50.00']]],
        ])->assertInvalid(['prix_programme.2027-08-21.extras']);

        $this->assertDatabaseEmpty('intervenants');
    }

    public function test_billed_days_cannot_exceed_the_service_period(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');

        $this->post(route('intervenants.store'), [
            ...$this->guide($groupe),
            'nombre_jours' => 4,
        ])->assertInvalid(['nombre_jours']);

        $this->assertDatabaseEmpty('intervenants');
    }

    public function test_an_accompanier_flat_rate_uses_the_price_once_and_requires_no_transport(): void
    {
        $groupe = $this->groupe('Groupe Atlas', 'GR-ATLAS');

        $reponse = $this->post(route('intervenants.store'), [
            ...$this->guide($groupe),
            'type' => 'accompagnateur',
            'origine' => null,
            'mode_tarification' => 'forfait',
            'prix' => '250.75',
            'devise' => 'MYR',
        ]);

        $intervenant = Intervenant::query()->sole();
        $reponse->assertSessionHasNoErrors()->assertRedirect(route('intervenants.show', $intervenant));
        $this->assertNull($intervenant->origine);
        $this->assertNull($intervenant->transport_id);
        $this->assertNull($intervenant->nombre_jours);
        $this->get(route('intervenants.show', $intervenant))->assertOk()->assertSeeText('250,75 MYR');
    }

    public function test_remote_requests_without_workspace_access_cannot_view_or_create_intervenants(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21'])
            ->get(route('intervenants.index'))->assertForbidden();
        $this->post(route('intervenants.store'))->assertForbidden();
        $this->assertDatabaseEmpty('intervenants');
    }

    private function groupe(string $nom, string $reference): Groupe
    {
        $voyage = Voyage::query()->create(['nom' => 'Malaisie–Singapour', 'destination' => 'Malaisie', 'duree_jours' => 3, 'statut' => 'actif']);

        return $voyage->groupes()->create([
            'nom' => $nom,
            'reference' => $reference,
            'date_depart' => '2027-08-21',
            'date_retour' => '2027-08-23',
        ]);
    }

    /** @return array<string, string> */
    private function guide(Groupe $groupe): array
    {
        return [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'type' => 'guide',
            'origine' => 'independant',
            'nom' => 'Siti Rahman',
            'contact' => '+60 12 345 6789',
            'langue' => 'Français',
            'pays' => 'Malaisie',
            'ville' => 'Kuala Lumpur',
            'date_debut' => '2027-08-21',
            'date_fin' => '2027-08-23',
            'mode_tarification' => 'journalier',
        ];
    }
}
