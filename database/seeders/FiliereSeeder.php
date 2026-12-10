<?php

namespace Database\Seeders;

use App\Models\Filiere;
use Illuminate\Database\Seeder;

/**
 * Les filières de l'Université de Technologies et de Management (UTM).
 * Les classes (Licence 1, 2, 3 et année académique) sont créées par l'administration.
 */
class FiliereSeeder extends Seeder
{
    public const FILIERES = [
        'GL' => 'Génie logiciel',
        'MI' => 'Maintenance industrielle',
        'GMP' => 'Génie mécanique et productique',
        'BTP' => 'Bâtiment et travaux publics',
        'ELT' => 'Électrotechnique',
        'EII' => 'Électronique et informatique industrielle',
        'ESA' => 'Économie et statistique appliquée',
        'TL' => 'Transport logistique',
        'FC' => 'Finance comptabilité',
        'RT' => 'Réseaux et télécoms',
    ];

    public function run(): void
    {
        foreach (self::FILIERES as $code => $libelle) {
            Filiere::firstOrCreate(['code' => $code], ['libelle' => $libelle]);
        }
    }
}
