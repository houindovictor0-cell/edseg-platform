<?php

namespace Database\Seeders;

use App\Models\Actualite;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seule actualité attestée par les documents de l'École :
 * le communiqué n°597-2025/UAC/ED-SEG/D/DA/SA du 28 août 2025.
 */
class ActualiteSeeder extends Seeder
{
    /** @return array<string, mixed> */
    public static function communique(): array
    {
        return [
            'titre' => 'Appel à candidature — Première année de thèse de doctorat 2025–2026',
            'contenu' => "Communiqué n°597-2025/UAC/ED-SEG/D/DA/SA\n\n"
                ."Le Directeur de l'École Doctorale des Sciences Économiques et de Gestion (ED-SEG) de l'Université d'Abomey-Calavi porte à la connaissance des titulaires d'un Diplôme d'Études Approfondies (DEA) ou d'un Master recherche en Économie ou en Gestion, désireux de s'inscrire en première année de thèse de doctorat au titre de l'année académique 2025-2026, qu'ils peuvent déposer leurs dossiers de candidature pour l'inscription à l'École Doctorale des Sciences Économiques et de Gestion, sise à Gbégamey.\n\n"
                ."Les dossiers sont reçus au Secrétariat Administratif de l'École du lundi 8 septembre au mardi 30 septembre 2025 à 16 heures, délai de rigueur.\n\n"
                ."La liste des pièces constitutives du dossier sera affichée à côté de ce communiqué à l'École Doctorale des Sciences Économiques et de Gestion.\n\n"
                ."Pour tout autre renseignement, s'adresser au Secrétariat Administratif ou appeler le 01 97 77 50 79.\n\n"
                ."Cotonou, le 28 août 2025\nLe Directeur, Emmanuel Cossi HOUNKOU, Professeur Titulaire des Universités",
            'image' => 'images/accueil-batiment-ed-seg.jpg',
            'categorie' => 'communique',
            'publiee' => true,
            'date_publication' => '2025-08-28 00:00:00',
        ];
    }

    public function run(): void
    {
        $auteur = User::role('admin')->first() ?? User::first();

        if (! $auteur) {
            throw new \RuntimeException('Aucun utilisateur trouvé : exécutez UserSeeder avant ActualiteSeeder.');
        }

        $communique = self::communique();

        Actualite::firstOrCreate(['titre' => $communique['titre']], $communique + ['user_id' => $auteur->id]);
    }
}
