<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modules = array_keys(User::MODULES);
        $europe = Destination::query()->where('slug', 'europe')->first();
        $asie = Destination::query()->where('slug', 'asie')->first();

        User::query()->updateOrCreate(
            ['email' => 'super@jarjinia.local'],
            [
                'name' => 'Super Administrateur',
                'password' => Hash::make('Super2026!'),
                'role' => 'super',
                'permissions' => $modules,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@jarjinia.local'],
            [
                'name' => 'Administrateur Jarjinia',
                'password' => Hash::make('Workspace2026'),
                'role' => 'admin',
                'permissions' => $modules,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'ahmed@jarjinia.local'],
            [
                'name' => 'Ahmed',
                'password' => Hash::make('Ahmed2026!'),
                'role' => 'manager',
                'permissions' => $modules,
                'destination_ids' => $europe ? [$europe->id] : [],
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'salim@jarjinia.local'],
            [
                'name' => 'Salim',
                'password' => Hash::make('Salim2026!'),
                'role' => 'manager',
                'permissions' => $modules,
                'destination_ids' => $asie ? [$asie->id] : [],
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
