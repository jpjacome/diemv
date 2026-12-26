<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Local only: an admin login and a demo community. Production gets its admins from
     * `php artisan make:filament-user` and its fans from the real page.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command?->warn('Nada que sembrar fuera de local: crea los accesos con php artisan make:filament-user.');

            return;
        }

        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Dr Pixel', 'password' => 'password']);

        $this->call([DemoCommunitySeeder::class, DemoContentSeeder::class]);
    }
}
