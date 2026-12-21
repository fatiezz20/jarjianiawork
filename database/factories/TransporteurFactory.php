<?php

namespace Database\Factories;

use App\Models\Transporteur;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transporteur> */
class TransporteurFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nom = fake()->unique()->company();

        return ['nom' => $nom, 'nom_normalise' => mb_strtolower($nom), 'telephone' => fake()->phoneNumber()];
    }
}
