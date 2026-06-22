<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // users random (factory)
        User::factory(5)->create();

        // fixed users
        $this->call([
            UserSeeder::class,
        ]);
    }
}