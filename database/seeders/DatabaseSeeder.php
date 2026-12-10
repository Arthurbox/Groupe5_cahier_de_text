<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed  (ou php artisan db:seed)
     *
     * Seules les 10 filières de l'UTM sont créées. Tout le reste (classes, matières,
     * comptes, cahiers, séances) est saisi dans l'application par l'administration.
     * Le compte d'administration est créé à la première ouverture (page /installation).
     */
    public function run(): void
    {
        $this->call(FiliereSeeder::class);
    }
}
