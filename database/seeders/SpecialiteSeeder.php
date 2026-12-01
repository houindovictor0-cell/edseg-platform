<?php

namespace Database\Seeders;

use App\Models\Mention;
use App\Models\Specialite;
use Illuminate\Database\Seeder;

/** Spécialités publiées par l'École sur la plateforme (relevé du 1er décembre 2026). */
class SpecialiteSeeder extends Seeder
{
    public function run(): void
    {
        $specialites = [
            ['ECO', 'EM-ECO', 'Economie Monétaire'],
            ['GES', 'CCG-GES', 'Comptabilité et Contrôle de Gestion'],
            ['GES', 'EI-GES', 'Entreprenariat et Innovation'],
            ['GES', 'FIN-GES', 'Finance'],
            ['GES', 'GRHO-GES', 'Gestion des Ressources Humaines et des Organisations'],
            ['GES', 'MARK-GES', 'Marketing'],
        ];

        $mentions = Mention::pluck('id', 'code');

        foreach ($specialites as [$mention, $code, $nom]) {
            Specialite::firstOrCreate(['code' => $code], [
                'mention_id' => $mentions[$mention] ?? null,
                'nom' => $nom,
                'duree_annees' => 3,
                'places_disponibles' => 20,
                'active' => true,
                'publiee' => true,
            ]);
        }

        $this->command?->info(count($specialites).' spécialités vérifiées.');
    }
}
