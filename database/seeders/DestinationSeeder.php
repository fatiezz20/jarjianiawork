<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Afrique', 'Europe', 'Asie', 'USA', 'Océanie', 'Amérique du Sud'] as $nom) {
            Destination::query()->firstOrCreate(
                ['slug' => Str::slug($nom)],
                ['nom' => $nom],
            );
        }
    }
}
