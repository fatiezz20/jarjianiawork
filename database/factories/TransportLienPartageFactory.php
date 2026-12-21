<?php

namespace Database\Factories;

use App\Models\Transport;
use App\Models\TransportLienPartage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransportLienPartage> */
class TransportLienPartageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['transport_id' => Transport::factory(), 'token_hash' => hash('sha256', random_bytes(32)), 'expires_at' => now()->addDay()];
    }
}
