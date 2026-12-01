<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChiffresClesSeeder extends Seeder
{
    /**
     * Valeurs issues des documents de l'École et des listes chargées. Sur le site, les quatre
     * premières sont recalculées en direct depuis la base (ChiffreCle::avecComptagesLive).
     */
    public function run(): void
    {
        $chiffres = [
            ['cle' => 'doctorants_inscrits',        'valeur' => '121', 'label' => 'Doctorants inscrits',   'description' => 'Doctorants des listes 2024-2025 (1re à 3e année)', 'ordre' => 1],
            ['cle' => 'theses_soutenues',           'valeur' => '267', 'label' => 'Thèses soutenues',      'description' => 'Thèses soutenues en Économie et en Gestion',       'ordre' => 2],
            ['cle' => 'enseignants_chercheurs',     'valeur' => '58',  'label' => 'Encadreurs-chercheurs', 'description' => '39 encadreurs nationaux et 19 enseignants étrangers', 'ordre' => 3],
            ['cle' => 'partenaires_internationaux', 'valeur' => '19',  'label' => 'Professeurs étrangers', 'description' => 'Professeurs étrangers appuyant l\'ED-SEG',          'ordre' => 4],
            ['cle' => 'laboratoires',               'valeur' => '8',   'label' => 'Laboratoires affiliés', 'description' => '8 laboratoires de recherche affiliés',              'ordre' => 5],
        ];

        foreach ($chiffres as $c) {
            DB::table('chiffres_cles')->insertOrIgnore($c + ['created_at' => now(), 'updated_at' => now()]);
        }

        $this->command?->info('Chiffres clés vérifiés.');
    }
}
