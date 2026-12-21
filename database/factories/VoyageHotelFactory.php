<?php

namespace Database\Factories;

use App\Models\Hotel;
use App\Models\Voyage;
use App\Models\VoyageHotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VoyageHotel> */
class VoyageHotelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'voyage_id' => fn (): string => Voyage::create([
                'nom' => 'Circuit '.fake()->city(),
                'destination' => 'Maroc',
                'duree_jours' => 7,
                'statut' => 'actif',
            ])->id,
            'hotel_id' => Hotel::factory(),
            'nombre_nuits' => 5,
        ];
    }
}
