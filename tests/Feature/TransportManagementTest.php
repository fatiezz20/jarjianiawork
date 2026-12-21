<?php

namespace Tests\Feature;

use App\Models\Transport;
use App\Models\TransportDevis;
use App\Models\TransportEtape;
use App\Models\Transporteur;
use App\Models\TransportExtra;
use App\Models\TransportJour;
use App\Models\TransportLienPartage;
use App\Models\TransportTip;
use App\Models\TransportZone;
use App\Services\TransportCouts;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class TransportManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('sqlite', config('database.default'));
        $this->artisan('migrate', ['--no-interaction' => true])->assertSuccessful();
    }

    public function test_transport_opens_locally_without_a_login(): void
    {
        $this->get(route('transport.index'))->assertOk()->assertSeeText('Gestion des transports');
        $this->get('/transport/connexion')->assertNotFound();
        $this->assertGuest();
    }

    public function test_transport_rejects_remote_requests_without_server_authentication(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21'])
            ->get(route('transport.index'), ['Remote-User' => 'administrateur'])->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get(route('transport.index'), ['X-Forwarded-For' => '203.0.113.21'])->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21', 'REMOTE_USER' => 'administrateur'])
            ->get(route('transport.index'))->assertOk();
    }

    public function test_country_table_groups_prices_without_mixing_currencies_or_repeating_a_shared_quote(): void
    {
        $malaisie = Transport::factory()->create();
        $groupe = $malaisie->groupe;

        $this->zoneEtForfait($malaisie, 'Malaisie', '8500.0000', 'MYR');
        $this->zoneEtForfait(Transport::factory()->for($groupe)->create(), 'MALAISIE', '25.1250', 'MYR');
        $this->zoneEtForfait(Transport::factory()->for($groupe)->create(), 'Malaisie', '15.3500', 'SGD');
        $partage = Transport::factory()->for($groupe)->create();
        $this->zoneEtForfait($partage, 'Malaisie', '300.0000', 'USD');
        TransportZone::factory()->for($partage)->create(['pays' => 'Singapour', 'ordre' => 2]);
        TransportZone::factory()->for(Transport::factory()->for($groupe))->create(['pays' => 'Thaïlande']);
        $autre = Transport::factory()->create();

        $reponse = $this->get(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]));

        $reponse->assertOk()->assertSeeTextInOrder(['Gestion des transports', 'Ajouter Transport', 'Pays', 'Prix total Transport', 'Actions'])
            ->assertSee('selected>Groupe test · 21/08/2027</option>', false)
            ->assertSeeText('8 525,125 MYR')->assertSeeText('15,35 SGD')
            ->assertSeeText('Transport multination / Montant non ventilé')->assertSeeText('En attente de devis')
            ->assertDontSeeText($autre->groupe->reference);
        $this->assertSame(1, substr_count($reponse->getContent(), '300,00 USD'));
        $this->get(route('transport.pays.show', [$groupe, TransportCouts::clePays('Malaisie')]))->assertOk()
            ->assertSeeTextInOrder(['Coût total', '8 525,125 MYR', 'Prestations', $malaisie->transporteur->nom]);
        $this->get(route('transport.pays.edit', [$groupe, TransportCouts::clePays('Malaisie')]))->assertOk()
            ->assertSeeText('Modifier les transports')->assertSeeText('Ajouter une prestation')
            ->assertSee('href="'.route('transport.edit', $malaisie).'"', false);
    }

    public function test_creation_reuses_a_transporteur_across_cities_and_rejects_an_unrelated_group(): void
    {
        $existant = Transport::factory()->create();
        $groupe = $existant->groupe;
        $autre = Transport::factory()->create()->groupe;
        $prestation = [
            'nouveau_transporteur' => ['nom' => 'Autocars Horizon', 'email' => 'devis@horizon.example'],
            'mode_tarification_prevu' => 'forfait', 'type_vehicule' => 'van',
            'date_debut' => '2027-08-21', 'date_fin' => '2027-08-23',
            'devise' => 'myr', 'prix_forfait' => '100.50',
            'zones' => [
                ['pays' => 'Malaisie', 'ville' => 'Kuala Lumpur'],
                ['pays' => 'Malaisie', 'ville' => 'Ipoh'],
            ],
        ];
        $penang = array_replace($prestation, ['zones' => [['pays' => 'Malaisie', 'ville' => 'Penang']], 'prix_forfait' => null]);
        $donnees = ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id, 'organisation' => 'multiple', 'prestations_json' => json_encode([$prestation, $penang])];

        $this->get(route('transport.create'))->assertOk()->assertSeeTextInOrder([
            'Ajouter Transport', '1. Voyage et Groupe', '2. Organisation du transport', '3. Organisation par pays',
            'Plusieurs transports pour ce pays', 'Nombre de transports', 'Tarification', 'Mode de devis',
            'Prix par jour', 'Prix total / Forfait', 'Prix du jour', 'Driver Tips',
            'Ville de départ', 'Ajouter une ville couverte', 'WhatsApp', 'Devise', 'Choisir une devise',
        ])->assertSee($groupe->nom)->assertDontSee($groupe->reference)
            ->assertSee('<select x-model="prestation.devise"', false)
            ->assertSee('<template x-if="prestation.mode_tarification_prevu === \'journalier\'">', false)
            ->assertDontSeeText('Nombre de jours')
            ->assertDontSeeText('Ajouter une journée')
            ->assertDontSeeText('Ajouter Circuit')
            ->assertDontSeeText('Titre du jour')
            ->assertDontSee('nouveau_transporteur.telephone', false)
            ->assertDontSee('nouveau_transporteur.contact_nom', false)
            ->assertDontSee('nouveau_transporteur.email', false);
        $this->post(route('transport.store'), array_replace($donnees, ['groupe_id' => $autre->id]))->assertSessionHasErrors('groupe_id');
        $horsPays = $prestation;
        $horsPays['zones'][1]['pays'] = 'Singapour';
        $this->post(route('transport.store'), array_replace($donnees, ['prestations_json' => json_encode([$horsPays, $penang])]))
            ->assertSessionHasErrors('prestations.0.zones.1.pays');
        $this->post(route('transport.store'), $donnees)->assertRedirect(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]));

        $agence = Transporteur::query()->where('nom', 'Autocars Horizon')->sole();
        $this->assertSame(2, $agence->transports()->count());
        $devis = TransportDevis::query()->sole();
        $this->assertSame('100.5000', $devis->prix_forfait);
        $transport = $devis->transport;
        $this->assertSame(['Kuala Lumpur', 'Ipoh'], $transport->zones()->pluck('ville')->all());
        $this->get(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]))
            ->assertSeeText('100,50 MYR');
        $this->get(route('transport.show', $transport))->assertSeeTextInOrder(['Départ', 'Kuala Lumpur (Malaisie)', 'Autres villes et zones couvertes', 'Ipoh (Malaisie)']);
        $this->get(route('transport.edit', $transport))->assertOk()->assertViewHas('tarificationVerrouillee', true)
            ->assertSeeTextInOrder([
                'Modifier la prestation', 'Pays et villes couverts', 'Dates, véhicule et tarification',
                'Le mode de tarification et la devise sont fixés par le devis enregistré.',
                'Enregistrer les modifications', 'Consulter le programme et les prix', 'Gérer les devis', 'Coordonnées de l’agence',
            ])
            ->assertDontSee(route('transport.circuit.edit', $transport))
            ->assertSee('href="'.route('transport.devis.edit', $transport).'"', false);
        $this->put(route('transport.update', $transport), [
            'voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id, 'organisation' => 'unique',
            'prestations' => [array_replace($prestation, ['nouveau_transporteur' => null, 'transporteur_id' => $agence->id, 'capacite' => 24, 'prix_forfait' => null])],
        ])->assertRedirect(route('transport.show', $transport));
        $this->assertSame(24, $transport->fresh()->capacite);

        $this->put(route('transport.transporteur.update', $transport), ['whatsapp' => '+60 12 345 6789', 'retour' => 'edition'])
            ->assertRedirect(route('transport.edit', $transport));
        $this->assertSame('devis@horizon.example', $agence->fresh()->email);
        $this->get(route('transport.show', $transport))->assertOk()
            ->assertSeeTextInOrder(['Véhicule', '24 places', 'WhatsApp', '+60 12 345 6789', 'Coûts et devis']);
    }

    public function test_creation_saves_daily_prices_as_a_draft_with_ordered_circuit_stops_and_an_optional_tip(): void
    {
        $existant = Transport::factory()->create();
        $groupe = $existant->groupe;

        $this->post(route('transport.store'), [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'organisation' => 'unique',
            'prestations_json' => json_encode([[
                'transporteur_id' => $existant->transporteur_id,
                'zones' => [['pays' => 'Malaisie', 'ville' => 'Kuala Lumpur']],
                'date_debut' => '2027-08-21', 'date_fin' => '2027-08-23',
                'mode_tarification_prevu' => 'journalier', 'devise' => 'myr', 'pourboire' => '25.50',
                'jours' => [
                    ['date' => '2027-08-23', 'prix' => '0.20'],
                    ['date' => '2027-08-21', 'prix' => '0.10', 'titre' => 'Visite', 'etapes' => [
                        ['nom_lieu' => 'Merdeka Square'], ['nom_lieu' => 'Central Market'],
                    ]],
                ],
            ]], JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]));

        $prestation = $groupe->transports()->where('id', '!=', $existant->id)->sole();
        $jours = $prestation->jours()->get();
        $brouillon = $prestation->devis()->sole();
        $prix = $brouillon->jours()->pluck('prix', 'transport_jour_id');
        $pourboire = $prestation->tips()->sole();

        $this->assertSame([1, 2, 3], $jours->pluck('numero_jour')->all());
        $this->assertSame('Visite', $jours[0]->titre);
        $this->assertSame(['Merdeka Square', 'Central Market'], $jours[0]->etapes()->pluck('nom_lieu')->all());
        $this->assertSame('brouillon', $brouillon->statut);
        $this->assertSame('journalier', $brouillon->mode_tarification);
        $this->assertSame(['0.1000', null, '0.2000'], $jours->map(fn (TransportJour $jour): ?string => $prix[$jour->id])->all());
        $this->assertSame('25.5000', $pourboire->montant);
        $this->assertSame('MYR', $pourboire->devise);
        $this->get(route('transport.show', $prestation))->assertOk()
            ->assertSeeTextInOrder(['Coûts et devis', 'Total provisoire', '0,30 MYR', 'Programme et tarifs', 'Jour 1', 'Visite', 'Merdeka Square', 'Prix du jour'])
            ->assertSee('value="0.1000"', false);
    }

    public function test_transport_uses_group_programme_days_and_saves_prices_by_date(): void
    {
        $existant = Transport::factory()->create();
        $groupe = $existant->groupe;
        $groupe->update([
            'programme_titre' => 'Programme Malaisie',
            'programme_date_debut' => '2027-08-22',
            'programme_date_fin' => '2027-08-23',
            'programme_jours' => [
                '2027-08-22' => [
                    'titre' => 'Visite de Putrajaya',
                    'trajets' => 'Kuala Lumpur → Putrajaya',
                    'trajets_extra' => [
                        ['trajet' => 'Détour par le marché', 'inclus' => true],
                        ['trajet' => 'Arrêt au jardin botanique', 'inclus' => false],
                    ],
                ],
                '2027-08-23' => ['titre' => 'Départ vers Malacca'],
            ],
        ]);
        $selection = ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id];
        $marche = hash('sha256', implode("\0", ['2027-08-22', 'Détour par le marché', 0]));
        $jardin = hash('sha256', implode("\0", ['2027-08-22', 'Arrêt au jardin botanique', 0]));

        $this->get(route('transport.create', $selection))->assertOk()
            ->assertViewHas('programmesGroupes', fn (array $programmes): bool => $programmes[$groupe->id] === [
                [
                    'date' => '2027-08-22', 'titre' => 'Visite de Putrajaya', 'trajet' => 'Kuala Lumpur → Putrajaya',
                    'trajets_extra' => [$marche => 'Détour par le marché', $jardin => 'Arrêt au jardin botanique'], 'numero' => 1,
                ],
                ['date' => '2027-08-23', 'titre' => 'Départ vers Malacca', 'trajet' => null, 'trajets_extra' => [], 'numero' => 2],
            ])
            ->assertSee('Visite de Putrajaya')
            ->assertSee('data-transport-description', false)
            ->assertSee('data-transport-trajets-extra', false)
            ->assertDontSeeText('Ajouter Circuit');

        $this->post(route('transport.store'), $selection + [
            'organisation' => 'unique',
            'prestations_json' => json_encode([[
                'transporteur_id' => $existant->transporteur_id,
                'zones' => [['pays' => 'Malaisie']],
                'date_debut' => '2027-08-21', 'date_fin' => '2027-08-23',
                'mode_tarification_prevu' => 'journalier', 'devise' => 'MYR',
                'jours' => [['date' => '2027-08-22', 'prix' => '80.00', 'titre' => 'Titre fourni par le formulaire']],
                'prix_trajets_extra' => [$marche => '25.50'],
            ]], JSON_THROW_ON_ERROR),
        ])->assertSessionHasNoErrors()->assertRedirect(route('transport.index', $selection));

        $transport = $groupe->transports()->whereKeyNot($existant->id)->sole();
        $brouillon = $transport->devis()->sole();
        $this->assertNotSame('Titre fourni par le formulaire', $transport->jours()->whereDate('date', '2027-08-22')->sole()->titre);
        $this->assertSame([$marche => '25.50'], $transport->prix_trajets_extra);

        $page = route('transport.show', $transport);
        $fiche = $this->get($page)->assertOk()
            ->assertSeeTextInOrder([
                'Jour 1', 'Visite de Putrajaya', '22/08/2027', 'Prix du jour', 'Description', 'Kuala Lumpur → Putrajaya',
                'Trajets extra', 'Détour par le marché', 'Arrêt au jardin botanique',
                'Jour 2', 'Départ vers Malacca', '23/08/2027', 'Prix du jour',
            ])
            ->assertSee('name="jours[2027-08-22][prix]"', false)
            ->assertDontSee('name="jours[2027-08-21][prix]"', false)
            ->assertSee('value="80.0000"', false)
            ->assertSee('name="prix_trajets_extra['.$marche.']"', false)
            ->assertSee('value="25.50"', false)
            ->assertSee('name="prix_trajets_extra['.$jardin.']"', false)
            ->assertDontSeeText('Titre fourni par le formulaire')
            ->assertDontSeeText('Modifier le circuit');

        $this->assertMatchesRegularExpression('/name="jours\[2027-08-23\]\[prix\]"[^>]*value=""/', $fiche->getContent());
        $this->assertSame(1, substr_count($fiche->getContent(), 'data-transport-description'));
        $this->assertMatchesRegularExpression('/<details\b(?![^>]*\sopen(?:\s|=|>))[^>]*data-transport-description[^>]*>\s*<summary\b[^>]*>.*?Kuala Lumpur → Putrajaya.*?<\/details>/su', $fiche->getContent());
        $this->assertSame(1, substr_count($fiche->getContent(), 'data-transport-trajets-extra'));
        $this->assertMatchesRegularExpression('/<details\b(?![^>]*\sopen(?:\s|=|>))[^>]*data-transport-trajets-extra[^>]*>\s*<summary\b[^>]*>.*?Détour par le marché.*?Arrêt au jardin botanique.*?<\/details>/su', $fiche->getContent());

        $prix = route('transport.prix.update', $transport);
        $this->from($page)->put($prix, ['prix_trajets_extra' => [str_repeat('f', 64) => '50']])
            ->assertSessionHasErrors('prix_trajets_extra')->assertRedirect($page);
        $this->put($prix, ['prix_trajets_extra' => [$jardin => '0']])
            ->assertSessionHasNoErrors()->assertRedirect($page);
        $this->assertSame([$marche => '25.50', $jardin => '0'], $transport->fresh()->prix_trajets_extra);
        $this->assertSame($brouillon->revision, $brouillon->fresh()->revision);

        $groupe->update(['programme_jours' => array_replace($groupe->programme_jours, [
            '2027-08-22' => ['titre' => 'Excursion à Cyberjaya', 'trajets' => 'Kuala Lumpur → Cyberjaya'],
        ])]);

        $version = ['brouillon_id' => $brouillon->id, 'revision' => $brouillon->revision];
        $this->from($page)->put($prix, $version + ['jours' => ['2027-08-21' => ['prix' => '40']]])
            ->assertSessionHasErrors('jours')->assertRedirect($page);
        $this->put($prix, $version + ['jours' => ['2027-08-23' => ['prix' => '95']]])
            ->assertSessionHasNoErrors()->assertRedirect($page);

        $this->assertSame(2, $transport->jours()->count());
        $this->get($page)->assertOk()
            ->assertSeeText('Excursion à Cyberjaya')->assertSeeText('Kuala Lumpur → Cyberjaya')
            ->assertSee('value="80.0000"', false)->assertSee('value="95.0000"', false)
            ->assertDontSee('data-transport-trajets-extra', false)
            ->assertDontSeeText('Visite de Putrajaya');
    }

    public function test_programme_extra_prices_remain_editable_on_a_flat_rate_transport(): void
    {
        $transport = Transport::factory()->create(['mode_tarification_prevu' => 'forfait']);
        $date = $transport->date_debut->toDateString();
        $transport->groupe->update([
            'programme_titre' => 'Programme Malaisie',
            'programme_date_debut' => $date,
            'programme_date_fin' => $date,
            'programme_jours' => [$date => ['trajets_extra' => [['trajet' => 'Visite du lac', 'inclus' => false]]]],
        ]);
        $cle = hash('sha256', implode("\0", [$date, 'Visite du lac', 0]));
        $page = route('transport.show', $transport);
        $prix = route('transport.prix.update', $transport);

        $this->get($page)->assertOk()
            ->assertSee('name="prix_trajets_extra['.$cle.']"', false)
            ->assertDontSee('name="jours[', false)
            ->assertSee($prix);

        $this->put($prix, ['prix_trajets_extra' => [$cle => '55.25']])->assertSessionHasNoErrors()->assertRedirect($page);
        $this->assertSame([$cle => '55.25'], $transport->fresh()->prix_trajets_extra);
        $this->assertSame(0, $transport->devis()->count());

        $this->put($prix, ['prix_trajets_extra' => [$cle => '']])->assertSessionHasNoErrors()->assertRedirect($page);
        $this->assertNull($transport->fresh()->prix_trajets_extra);
    }

    public function test_creation_rejects_incompatible_tariffs_and_invalid_circuit_dates(): void
    {
        $existant = Transport::factory()->create();
        $groupe = $existant->groupe;

        $this->post(route('transport.store'), [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'organisation' => 'unique',
            'prestations' => [[
                'transporteur_id' => $existant->transporteur_id,
                'zones' => [['pays' => 'Malaisie']],
                'date_debut' => '2027-08-21', 'date_fin' => '2027-08-23',
                'mode_tarification_prevu' => 'forfait', 'devise' => 'MYR', 'nombre_jours' => 2,
                'jours' => [
                    ['date' => '2027-08-21', 'prix' => '100.00'],
                    ['date' => '2027-08-21'],
                    ['date' => '2027-08-24'],
                ],
            ]],
        ])->assertSessionHasErrors(['prestations.0.nombre_jours', 'prestations.0.jours.0.prix', 'prestations.0.jours.1.date', 'prestations.0.jours.2.date']);

        $this->assertSame(1, $groupe->transports()->count());
    }

    public function test_creation_links_extras_to_the_selected_day_and_keeps_their_draft_prices_separate(): void
    {
        $existant = Transport::factory()->create();
        $groupe = $existant->groupe;

        $this->post(route('transport.store'), [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'organisation' => 'unique',
            'prestations_json' => json_encode([[
                'transporteur_id' => $existant->transporteur_id,
                'zones' => [['pays' => 'Malaisie']],
                'date_debut' => '2027-08-21', 'date_fin' => '2027-08-22',
                'mode_tarification_prevu' => 'journalier', 'devise' => 'EUR',
                'jours' => [
                    ['date' => '2027-08-21', 'prix' => '100.00'],
                    ['date' => '2027-08-22', 'prix' => '120.00', 'extras' => [
                        ['description' => 'Détour par le marché', 'prix' => '35.50'],
                        ['description' => 'Arrêt supplémentaire', 'prix' => null],
                    ]],
                ],
            ]], JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]));

        $transport = $groupe->transports()->where('id', '!=', $existant->id)->sole();
        $extra = $transport->extras()->where('description', 'Détour par le marché')->sole();
        $sansPrix = $transport->extras()->where('description', 'Arrêt supplémentaire')->sole();
        $proposition = $extra->propositions()->sole();
        $devis = $transport->devis()->sole();

        $this->assertSame('2027-08-22', $extra->jour->date->toDateString());
        $this->assertSame($extra->jour->id, $sansPrix->jour->id);
        $this->assertSame('35.5000', $proposition->prix_propose);
        $this->assertSame('EUR', $proposition->devise);
        $this->assertSame('brouillon', $proposition->statut);
        $this->assertSame($devis->id, $proposition->transport_devis_id);
        $this->assertSame('120.0000', $devis->jours()->where('transport_jour_id', $extra->jour->id)->sole()->prix);
        $this->assertSame('en_attente', $sansPrix->statut);
        $this->assertSame(0, $sansPrix->propositions()->count());

        $this->get(route('transport.show', $transport))->assertOk()
            ->assertSeeText('220,00 EUR')
            ->assertSeeTextInOrder(['Jour 2', 'Détour par le marché', 'Prix en brouillon', '35,50 EUR']);
    }

    public function test_creation_saves_only_the_manually_selected_days_and_the_whatsapp_contact(): void
    {
        $groupe = Transport::factory()->create()->groupe;

        $this->post(route('transport.store'), [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'organisation' => 'unique',
            'prestations_json' => json_encode([[
                'nouveau_transporteur' => ['nom' => 'Transport Malaisie', 'whatsapp' => '+60 12 345 6789'],
                'zones' => [['pays' => 'Malaisie']],
                'date_debut' => '2027-08-21', 'date_fin' => '2027-08-25',
                'mode_tarification_prevu' => 'journalier', 'devise' => 'MYR',
                'nombre_jours' => 2,
                'jours' => [
                    ['date' => '2027-08-21', 'prix' => '125.50'],
                    ['date' => '2027-08-22', 'prix' => null],
                ],
            ]], JSON_THROW_ON_ERROR),
        ])->assertRedirect(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]));

        $agence = Transporteur::query()->where('nom', 'Transport Malaisie')->sole();
        $transport = $agence->transports()->sole();

        $this->assertSame('+60 12 345 6789', $agence->whatsapp);
        $this->assertSame('2027-08-25', $transport->date_fin->toDateString());
        $this->assertSame(['2027-08-21', '2027-08-22'], $transport->jours()->get()->map(fn (TransportJour $jour): string => $jour->date->toDateString())->all());
        $this->assertSame(2, $transport->devis()->sole()->jours()->count());
    }

    public function test_delete_checks_confirmation_and_keeps_a_prestation_with_quotes(): void
    {
        $transport = Transport::factory()->create();
        TransportZone::factory()->for($transport)->create(['pays' => 'Malaisie']);
        $route = route('transport.pays.destroy', [$transport->groupe_id, TransportCouts::clePays('Malaisie')]);
        $devis = TransportDevis::factory()->for($transport)->create();

        $this->delete($route)->assertSessionHasErrors('confirmer');
        $this->delete($route, ['confirmer' => '1'])->assertSessionHasErrors('confirmer');

        $this->assertModelExists($transport);
        $this->assertModelExists($devis);
        $vide = Transport::factory()->for($transport->groupe)->create();
        TransportZone::factory()->for($vide)->create(['pays' => 'Thaïlande']);
        $this->delete(route('transport.pays.destroy', [$transport->groupe_id, TransportCouts::clePays('Thaïlande')]), ['confirmer' => '1'])->assertRedirect();
        $this->assertModelMissing($vide);
    }

    public function test_daily_quotes_retain_the_submitted_circuit_and_accepted_prices_when_revised(): void
    {
        $transport = Transport::factory()->create(['mode_tarification_prevu' => 'journalier']);
        $circuit = route('transport.circuit.update', $transport);
        $devis = route('transport.devis.update', $transport);

        $this->put($circuit, ['jours_json' => json_encode([
            ['date' => '2027-08-21', 'titre' => 'Kuala Lumpur', 'etapes' => [
                ['nom_lieu' => 'Merdeka Square'], ['nom_lieu' => 'Central Market'],
            ]],
            ['date' => '2027-08-22', 'titre' => 'Putrajaya'],
        ])])->assertRedirect(route('transport.show', $transport));
        [$premier, $second] = $transport->jours()->get()->all();
        $this->get(route('transport.circuit.edit', $transport))->assertOk()->assertSeeText('Prix journalier');
        $this->post($devis, ['type_devis' => 'initial', 'action' => 'soumettre', 'jours' => [$premier->id => ['prix' => '10.10']]])->assertRedirect();
        $incomplet = $transport->devis()->firstOrFail();
        $this->patch(route('transport.devis.accepter', [$transport, $incomplet]))->assertSessionHasErrors('devis');

        $this->post($devis, [
            'type_devis' => 'initial', 'action' => 'soumettre',
            'jours' => [$premier->id => ['prix' => '0.10'], $second->id => ['prix' => '0.20']],
        ])->assertRedirect();
        $accepte = $transport->devis()->firstOrFail();
        $this->patch(route('transport.devis.accepter', [$transport, $accepte]))->assertRedirect();
        $this->put($circuit, ['jours' => [
            ['id' => $premier->id, 'date' => '2027-08-21', 'titre' => 'Kuala Lumpur', 'etapes' => [['nom_lieu' => 'Petronas Towers']]],
            ['id' => $second->id, 'date' => '2027-08-22', 'titre' => 'Putrajaya'],
        ]])->assertRedirect();

        $this->assertSame('accepte', $accepte->fresh()->statut);
        $this->assertSame('Merdeka Square', $accepte->fresh()->circuit_snapshot[0]['etapes'][0]['nom']);
        $this->assertSame('Petronas Towers', $premier->etapes()->sole()->nom_lieu);
        $this->get(route('transport.show', $transport))->assertOk()->assertSeeText('0,30 MYR');
        $this->get(route('transport.devis.edit', $transport))->assertOk()->assertSeeTextInOrder([
            'Liste des devis', 'Version', 'Type de devis', 'Montant', 'Statut',
            'Version 2', '0,30 MYR', 'Accepté', 'Version 1', '10,10 MYR', 'Soumis',
        ]);
        $this->get(route('transport.circuit.devis-pdf', [$transport, 'version' => $accepte->id]))
            ->assertOk()->assertDownload('devis-transport-v2.pdf')->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_extras_are_counted_only_after_acceptance_and_tips_keep_their_own_currency(): void
    {
        $transport = Transport::factory()->create();
        $initial = $this->zoneEtForfait($transport, 'Malaisie', '8500.0000', 'MYR');

        $this->post(route('transport.extras.store', $transport), ['date' => '2027-08-24', 'description' => 'Transfert en plus', 'notes' => 'Référence interne'])
            ->assertRedirect();
        $extra = $transport->extras()->sole();
        $this->assertTrue($extra->jour->extra_seulement);
        $this->assertSame('en_attente', $extra->statut);
        $this->get(route('transport.show', $transport))->assertOk()->assertSeeText('Total provisoire');

        $prix = ['type_devis' => 'complementaire', 'action' => 'soumettre', 'extras' => [$extra->id => ['prix' => '100.00', 'devise' => 'MYR']]];
        $this->post(route('transport.devis.update', $transport), $prix)->assertRedirect();
        $ancienne = $extra->propositions()->sole();
        $decision = route('transport.extras.decision', [$transport, $ancienne]);
        $this->patch($decision, ['decision' => 'refuser'])->assertRedirect();

        $this->post(route('transport.devis.update', $transport), $prix)->assertRedirect();
        $proposition = $extra->propositions()->where('statut', 'propose')->sole();
        $this->patch(route('transport.extras.decision', [$transport, $proposition]), ['decision' => 'accepter'])->assertRedirect();
        $this->patch($decision, ['decision' => 'accepter'])->assertSessionHasErrors('extra');
        $this->post(route('transport.tips.store', $transport), ['montant' => '20.00', 'devise' => 'SGD'])->assertRedirect();

        $this->assertSame('8500.0000', $initial->fresh()->prix_forfait);
        $this->assertSame('refuse', $ancienne->fresh()->statut);
        $this->assertSame('accepte', $extra->fresh()->statut);
        $this->get(route('transport.show', $transport))->assertOk()->assertSeeText('8 600,00 MYR')->assertSeeText('20,00 SGD');
        $this->get(route('transport.devis.edit', $transport))->assertOk()->assertSeeTextInOrder([
            'Liste des devis', 'Version 3', 'Devis complémentaire', '100,00 MYR', 'Accepté',
            'Version 2', 'Devis complémentaire', '100,00 MYR', 'Refusé',
        ]);

        $tip = $transport->tips()->sole();
        $this->put(route('transport.tips.update', [$transport, $tip]), ['montant' => '25.00', 'devise' => 'SGD'])->assertRedirect();
        $this->assertSame('25.0000', $tip->fresh()->montant);
        $this->delete(route('transport.tips.destroy', [$transport, $tip]))->assertRedirect();
        $this->assertModelMissing($tip);
    }

    public function test_external_link_is_hashed_scoped_revocable_and_expires(): void
    {
        config(['services.transport.portal_url' => 'https://portail.example.test']);
        $transport = Transport::factory()->create();
        $page = route('transport.show', $transport);
        TransportTip::factory()->for($transport)->create(['nom_chauffeur' => 'Chauffeur privé', 'notes' => 'Note privée']);
        $autre = Transport::factory()->create();
        $jourAutre = TransportJour::factory()->for($autre)->create();
        $devisAutre = TransportDevis::factory()->for($autre)->create();

        $this->from($page)->post(route('transport.liens.store', $transport), ['duree' => 2])->assertRedirect($page);
        $url = Crypt::decryptString(session('lien_transport'));
        $token = basename($url);
        $dossiersAdmin = route('dossiers.index');
        $lienHorsPortail = route('transport.portail.show', $token);
        $lien = $transport->liens()->sole();
        $revoquer = route('transport.liens.destroy', [$transport, $lien]);
        $this->assertSame(hash('sha256', $token), $lien->token_hash);
        $this->get($page)->assertOk()->assertSee($url);
        $this->get($page)->assertOk()->assertDontSee($url);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21']);
        $this->get($url)->assertOk()->assertSeeText('Circuit et devis de transport')->assertDontSeeText('Driver Tips')
            ->assertDontSeeText('Chauffeur privé')->assertDontSeeText('Note privée')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringNotContainsString($token, json_encode(session()->all(), JSON_THROW_ON_ERROR));
        $this->get('https://portail.example.test/dossiers')->assertNotFound();
        $this->get($dossiersAdmin)->assertForbidden();
        $this->get($lienHorsPortail)->assertNotFound();
        $this->get($url.'/circuit.pdf?version='.$devisAutre->id)->assertNotFound();
        $this->post($url, ['type_devis' => 'initial', 'action' => 'soumettre', 'jours' => [$jourAutre->id => ['prix' => '0.01']]])
            ->assertSessionHasErrors('jours')->assertRedirect($url.'?type=initial');
        $this->post($url, ['type_devis' => 'initial', 'action' => 'brouillon', 'prix_forfait' => '123.50'])->assertRedirect();
        $brouillon = $transport->devis()->sole();
        $this->post($url, [
            'type_devis' => 'initial', 'action' => 'soumettre', 'prix_forfait' => '123.50',
            'brouillon_id' => $brouillon->id, 'revision' => $brouillon->revision,
        ])->assertRedirect();
        $this->assertSame('soumis', $brouillon->fresh()->statut);
        $sansPrix = $this->get($url.'/circuit.pdf')->assertOk()->assertDownload('circuit-transport.pdf');
        $this->assertStringStartsWith('%PDF-1.4', $sansPrix->streamedContent());
        $this->assertStringNotContainsString(bin2hex('123,50'), $sansPrix->streamedContent());

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->delete($revoquer)->assertRedirect();
        $this->get($url)->assertNotFound();
        $expire = TransportLienPartage::factory()->for($transport)->create([
            'token_hash' => hash('sha256', str_repeat('a', 64)), 'expires_at' => now()->subSecond(),
        ]);
        $this->assertFalse($expire->estActif());
        $this->get('https://portail.example.test/devis-transport/'.str_repeat('a', 64))->assertNotFound();
    }

    public function test_staff_can_share_a_circuit_before_the_carrier_proposes_a_daily_quote(): void
    {
        config(['services.transport.portal_url' => 'https://portail.example.test']);
        $groupe = Transport::factory()->create()->groupe;

        $this->post(route('transport.store'), [
            'voyage_id' => $groupe->voyage_id,
            'groupe_id' => $groupe->id,
            'organisation' => 'unique',
            'prestations' => [[
                'zones' => [['pays' => 'Malaisie', 'ville' => 'Kuala Lumpur']],
                'date_debut' => '2027-08-21', 'date_fin' => '2027-08-22',
                'mode_tarification_prevu' => 'forfait', 'devise' => 'MYR',
                'jours' => [
                    ['date' => '2027-08-21', 'titre' => 'Visite de Kuala Lumpur', 'etapes' => [['nom_lieu' => 'Central Market']]],
                    ['date' => '2027-08-22', 'titre' => 'Retour à l’aéroport', 'extras' => [['description' => 'Arrêt supplémentaire']]],
                ],
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $transport = $groupe->transports()->whereNull('transporteur_id')->sole();
        [$premierJour, $secondJour] = $transport->jours()->get()->all();
        $extra = $transport->extras()->sole();
        $fiche = route('transport.show', $transport);
        $gestionDevis = route('transport.devis.edit', $transport);
        $this->get($fiche)->assertOk()->assertSeeText('Générer un lien');
        $this->from($fiche)->post(route('transport.liens.store', $transport), ['duree' => 14])->assertRedirect($fiche);
        $url = Crypt::decryptString(session('lien_transport'));

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21']);
        $this->get($url)->assertOk()
            ->assertSeeTextInOrder(['Prix par jour', 'Prix total / Forfait', 'Visite de Kuala Lumpur', 'Central Market', 'Arrêt supplémentaire'])
            ->assertSee('name="infos_prestataire[modele_vehicule]"', false)
            ->assertSee('name="infos_prestataire[capacite]"', false);
        $this->put('https://portail.example.test'.route('transport.circuit.update', $transport, absolute: false))
            ->assertNotFound();
        $this->post('https://portail.example.test'.route('transport.extras.store', $transport, absolute: false))
            ->assertNotFound();
        $this->post($url, [
            'type_devis' => 'initial', 'mode_tarification' => 'journalier', 'action' => 'soumettre',
            'jours' => [$premierJour->id => ['prix' => '100', 'titre' => 'Autre destination']],
        ])->assertSessionHasErrors('jours.'.$premierJour->id);

        $this->post($url, [
            'type_devis' => 'initial', 'mode_tarification' => 'journalier', 'action' => 'soumettre',
            'infos_prestataire' => [
                'nom_societe' => 'Autocars Nusantara', 'type_vehicule' => 'bus', 'modele_vehicule' => 'Tourismo',
                'annee_vehicule' => '2025', 'capacite' => '48',
            ],
            'jours' => [$premierJour->id => ['prix' => '100.50'], $secondJour->id => ['prix' => '125.25']],
            'extras' => [$extra->id => ['prix' => '30', 'devise' => 'MYR']],
        ])->assertSessionHasNoErrors()->assertRedirect($url.'?type=initial');

        $devis = $transport->devis()->sole();
        $this->assertSame('soumis', $devis->statut);
        $this->assertSame('journalier', $devis->mode_tarification);
        $this->assertSame($transport->liens()->sole()->id, $devis->transport_lien_partage_id);
        $this->assertSame('Autocars Nusantara', $devis->infos_prestataire['nom_societe']);
        $this->assertSame('100.5000', $devis->jours()->where('transport_jour_id', $premierJour->id)->sole()->prix);
        $this->assertSame('30.0000', $devis->extras()->sole()->prix_propose);
        $this->assertNull($transport->fresh()->transporteur_id);
        $this->assertNull($transport->fresh()->modele_vehicule);
        $this->assertSame('Visite de Kuala Lumpur', $premierJour->fresh()->titre);
        $this->assertSame('Arrêt supplémentaire', $transport->extras()->sole()->description);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->get($gestionDevis)->assertOk()
            ->assertSeeText('Autocars Nusantara')->assertSee('Tourismo')->assertSeeText('225,75 MYR');
        $this->patch(route('transport.devis.accepter', [$transport, $devis]))->assertSessionHasNoErrors()->assertRedirect();

        $transport->refresh();
        $this->assertSame('accepte', $devis->fresh()->statut);
        $this->assertSame('Autocars Nusantara', $transport->transporteur->nom);
        $this->assertSame('bus', $transport->type_vehicule);
        $this->assertSame('Tourismo', $transport->modele_vehicule);
        $this->assertSame(2025, $transport->annee_vehicule);
        $this->assertSame(48, $transport->capacite);
        $this->get($fiche)->assertOk()->assertSeeText('48 places')->assertSeeText('Prix par jour');
    }

    public function test_supplier_links_isolate_drafts_from_staff_and_other_links(): void
    {
        config(['services.transport.portal_url' => 'https://portail.example.test']);
        $transport = Transport::factory()->create();
        $fiche = route('transport.show', $transport);
        $brouillonInterne = TransportDevis::factory()->for($transport)->create(['prix_forfait' => '411.0000']);
        $premierJeton = str_repeat('a', 64);
        $secondJeton = str_repeat('b', 64);
        $premierLien = TransportLienPartage::factory()->for($transport)->create(['token_hash' => hash('sha256', $premierJeton)]);
        TransportLienPartage::factory()->for($transport)->create(['token_hash' => hash('sha256', $secondJeton)]);
        $premiereUrl = TransportLienPartage::url($premierJeton);
        $secondeUrl = TransportLienPartage::url($secondJeton);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21']);
        $this->get($premiereUrl)->assertOk()->assertDontSee('411.0000');
        $this->get($premiereUrl.'/circuit.pdf?version='.$brouillonInterne->id)->assertNotFound();
        $this->post($premiereUrl, [
            'type_devis' => 'initial', 'mode_tarification' => 'forfait', 'action' => 'brouillon',
            'prix_forfait' => '988.60', 'infos_prestataire' => ['nom_societe' => 'Compagnie du premier lien'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $brouillonPrestataire = $transport->devis()->where('transport_lien_partage_id', $premierLien->id)->sole();
        $this->assertSame('988.6000', $brouillonPrestataire->prix_forfait);
        $this->assertSame('411.0000', $brouillonInterne->fresh()->prix_forfait);
        $this->get($premiereUrl)->assertOk()->assertSee('988.6000')->assertSee('Compagnie du premier lien');
        $this->get($secondeUrl)->assertOk()->assertDontSee('988.6000')->assertDontSee('Compagnie du premier lien');
        $this->get($secondeUrl.'/circuit.pdf?version='.$brouillonPrestataire->id)->assertNotFound();
        $this->post($premiereUrl, [
            'type_devis' => 'initial', 'mode_tarification' => 'forfait', 'action' => 'brouillon',
            'brouillon_id' => $brouillonPrestataire->id, 'revision' => $brouillonPrestataire->revision,
            'prix_forfait' => '865.42', 'infos_prestataire' => ['nom_societe' => 'Saisie privée incomplète', 'capacite' => '501'],
        ])->assertSessionHasErrors('infos_prestataire.capacite');
        $this->get($secondeUrl)->assertOk()->assertDontSee('865.42')->assertDontSee('Saisie privée incomplète');

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->get($fiche)->assertOk()->assertSeeText('411,00 MYR')->assertDontSeeText('988,60 MYR');
    }

    public function test_staff_can_submit_a_flat_rate_and_vehicle_details_from_a_daily_plan(): void
    {
        $transport = Transport::factory()->create(['mode_tarification_prevu' => 'journalier']);
        $jour = TransportJour::factory()->for($transport)->create();

        $this->post(route('transport.devis.update', $transport), [
            'type_devis' => 'initial', 'mode_tarification' => 'forfait', 'action' => 'soumettre',
            'prix_forfait' => '550.00', 'infos_prestataire' => ['modele_vehicule' => 'Sprinter', 'capacite' => '16'],
            'jours' => [$jour->id => ['notes' => 'Heure à confirmer']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $devis = $transport->devis()->sole();
        $this->assertNull($devis->transport_lien_partage_id);
        $this->assertSame('forfait', $devis->mode_tarification);
        $this->assertSame('550.0000', $devis->prix_forfait);
        $this->assertNull($devis->jours()->sole()->prix);
        $this->assertSame('Sprinter', $devis->infos_prestataire['modele_vehicule']);
        $this->get(route('transport.devis.edit', $transport))->assertOk()->assertSeeText('550,00 MYR');
    }

    public function test_the_country_link_opens_only_eligible_transports_without_creating_a_share_token(): void
    {
        $transport = Transport::factory()->create();
        $groupe = $transport->groupe;
        TransportZone::factory()->for($transport)->create(['pays' => 'Malaisie', 'ville' => 'Kuala Lumpur']);
        $autreGroupe = Transport::factory()->create();
        TransportZone::factory()->for($autreGroupe)->create(['pays' => 'Malaisie']);
        $autrePays = Transport::factory()->for($groupe)->create();
        TransportZone::factory()->for($autrePays)->create(['pays' => 'Singapour']);
        $lien = route('transport.pays.lien', [$groupe, TransportCouts::clePays('Malaisie')]);

        $this->get(route('transport.index', ['voyage_id' => $groupe->voyage_id, 'groupe_id' => $groupe->id]))
            ->assertOk()->assertSee('href="'.$lien.'"', false);
        $this->get($lien)->assertRedirect(route('transport.lien.edit', $transport));

        $second = Transport::factory()->for($groupe)->create();
        TransportZone::factory()->for($second)->create(['pays' => 'Malaisie', 'ville' => 'Penang']);

        $this->get($lien)->assertOk()->assertSeeText('Kuala Lumpur')->assertSeeText('Penang')
            ->assertSee(route('transport.lien.edit', $transport))->assertSee(route('transport.lien.edit', $second))
            ->assertDontSee(route('transport.lien.edit', $autreGroupe))->assertDontSee(route('transport.lien.edit', $autrePays))
            ->assertDontSee('<aside', false);
        $this->assertDatabaseEmpty('transport_liens_partage');
    }

    public function test_the_standalone_staff_form_updates_only_supplier_details_and_prices(): void
    {
        $transport = Transport::factory()->create(['mode_tarification_prevu' => 'journalier']);
        $jour = TransportJour::factory()->for($transport)->create(['titre' => 'Accueil du groupe']);
        TransportEtape::factory()->for($jour, 'jour')->create(['nom_lieu' => 'Étape réservée au circuit']);
        $extra = TransportExtra::factory()->for($jour, 'jour')->create(['description' => 'Trajet extra réservé']);
        $brouillon = TransportDevis::factory()->for($transport)->create([
            'mode_tarification' => 'journalier', 'notes_generales' => 'Note existante',
        ]);
        $brouillon->jours()->create(['transport_jour_id' => $jour->id, 'prix' => '100', 'notes' => 'Note de la journée']);
        $brouillon->extras()->create(['transport_extra_id' => $extra->id, 'prix_propose' => '25', 'devise' => 'MYR', 'statut' => 'brouillon']);
        $page = route('transport.lien.edit', $transport);

        $this->get($page)->assertOk()
            ->assertSeeText($transport->groupe->voyage->nom)->assertSeeText('Groupe test')
            ->assertSeeText('Accueil du groupe')->assertSee('name="jours['.$jour->id.'][prix]"', false)
            ->assertSee(route('transport.lien.update', $transport))
            ->assertDontSeeText('Étape réservée au circuit')->assertDontSeeText('Trajet extra réservé')
            ->assertDontSeeText('Note existante')->assertDontSee('<aside', false)
            ->assertDontSee('name="voyage_id"', false)->assertDontSee('name="groupe_id"', false)
            ->assertDontSee('name="jours['.$jour->id.'][titre]"', false);

        $this->post(route('transport.lien.update', $transport), [
            'type_devis' => 'initial', 'action' => 'brouillon', 'mode_tarification' => 'journalier',
            'brouillon_id' => $brouillon->id, 'revision' => $brouillon->revision,
            'infos_prestataire' => ['nom_societe' => 'Autocars indépendants', 'capacite' => '40'],
            'jours' => [$jour->id => ['prix' => '145.50']],
        ])->assertSessionHasNoErrors()->assertRedirect($page);

        $brouillon->refresh();
        $this->assertSame('Autocars indépendants', $brouillon->infos_prestataire['nom_societe']);
        $this->assertSame('145.5000', $brouillon->jours()->sole()->prix);
        $this->assertSame('Note de la journée', $brouillon->jours()->sole()->notes);
        $this->assertSame('Note existante', $brouillon->notes_generales);
        $this->assertSame('25.0000', $brouillon->extras()->sole()->prix_propose);
        $this->assertSame('Accueil du groupe', $jour->fresh()->titre);
        $this->assertSame('Trajet extra réservé', $extra->fresh()->description);
    }

    public function test_a_supplier_price_link_exposes_and_accepts_only_the_standalone_quote_fields(): void
    {
        config(['services.transport.portal_url' => 'https://portail.example.test']);
        $transport = Transport::factory()->create();
        $jour = TransportJour::factory()->for($transport)->create(['titre' => 'Accueil du groupe']);
        TransportEtape::factory()->for($jour, 'jour')->create(['nom_lieu' => 'Étape du circuit']);
        $extra = TransportExtra::factory()->for($jour, 'jour')->create(['description' => 'Trajet extra']);
        $page = route('transport.lien.edit', $transport);

        $this->get($page)->assertOk()->assertSee(route('transport.liens.store', $transport))
            ->assertSee('name="saisie_tarifs"', false);
        $this->from($page)->post(route('transport.liens.store', $transport), ['duree' => 14, 'saisie_tarifs' => 1])
            ->assertSessionHasNoErrors()->assertRedirect($page);
        $url = Crypt::decryptString(session('lien_transport_saisie.'.$transport->id));
        $this->assertTrue($transport->liens()->sole()->saisie_tarifs);
        $this->get($page)->assertOk()->assertSee($url);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.21']);
        $this->get($url)->assertOk()->assertSeeText('Accueil du groupe')->assertSeeText('Groupe test')
            ->assertSee('name="infos_prestataire[nom_societe]"', false)
            ->assertDontSeeText('Étape du circuit')->assertDontSeeText('Trajet extra')->assertDontSee('<aside', false)
            ->assertDontSee(route('transport.lien.update', $transport));
        $this->get($url.'/circuit.pdf')->assertNotFound();
        $this->get($page)->assertForbidden();

        $donnees = [
            'type_devis' => 'initial', 'action' => 'soumettre', 'mode_tarification' => 'journalier',
            'infos_prestataire' => ['nom_societe' => 'Autocars du voyage'],
            'jours' => [$jour->id => ['prix' => '140.25']],
        ];
        $this->post($url, array_replace($donnees, [
            'jours' => [$jour->id => ['prix' => '140.25', 'titre' => 'Titre modifié', 'notes' => 'Note ajoutée']],
            'extras' => [$extra->id => ['prix' => '30', 'devise' => 'MYR']],
            'notes_generales' => 'Note générale ajoutée',
            'groupe_id' => $transport->groupe_id,
        ]))->assertSessionHasErrors(['jours.'.$jour->id, 'extras', 'notes_generales', 'groupe_id']);
        $this->assertDatabaseEmpty('transport_devis');

        $this->post($url, $donnees)->assertSessionHasNoErrors()->assertRedirect();
        $devis = $transport->devis()->sole();
        $this->assertSame('140.2500', $devis->jours()->sole()->prix);
        $this->assertSame('Autocars du voyage', $devis->infos_prestataire['nom_societe']);
        $this->get($url.'/circuit.pdf?version='.$devis->id)->assertNotFound();
    }

    private function zoneEtForfait(Transport $transport, string $pays, string $prix, string $devise): TransportDevis
    {
        TransportZone::factory()->for($transport)->create(['pays' => $pays]);

        return TransportDevis::factory()->for($transport)->create([
            'devise' => $devise, 'prix_forfait' => $prix, 'statut' => 'accepte', 'accepte_le' => now(),
        ]);
    }
}
