<?php

namespace App\Services;

use App\Models\These;
use Database\Seeders\TheseGestionSeeder;
use Database\Seeders\TheseSeeder;

/**
 * Répare les thèses chargées par les scripts d'origine : auteur jamais enregistré
 * et mots-clés recopiés à l'identique sur toutes les thèses.
 * Les valeurs saisies ou modifiées dans l'administration ne sont pas touchées.
 */
class CorrectionTheses
{
    public const MOTS_CLES_FICTIFS = [
        'gestion, PME, Bénin, performance, gouvernance',
        'économie, Bénin, UEMOA, développement',
    ];

    /** @return array{auteurs:int, mots_cles:int} */
    public function appliquer(): array
    {
        $motsCles = These::whereIn('mot_cles', self::MOTS_CLES_FICTIFS)->update(['mot_cles' => null]);
        $auteurs = 0;

        foreach ($this->auteursParThese() as $these) {
            $auteurs += These::where('titre', $these['titre'])
                ->whereYear('date_soutenance', $these['annee'])
                ->whereNull('auteur')
                ->whereNull('doctorant_id')
                ->update(['auteur' => $these['auteur']]);
        }

        return ['auteurs' => $auteurs, 'mots_cles' => $motsCles];
    }

    /**
     * Un titre partagé la même année par deux auteurs différents est ignoré (attribution incertaine).
     *
     * @return array<int, array{titre:string, annee:int, auteur:string}>
     */
    private function auteursParThese(): array
    {
        return collect([...TheseSeeder::donnees(), ...TheseGestionSeeder::donnees()])
            ->map(fn (array $d) => [
                'titre' => $d['titre'],
                'annee' => $d['annee'],
                'auteur' => self::nomComplet($d),
            ])
            ->groupBy(fn (array $d) => $d['annee'].'|'.$d['titre'])
            ->filter(fn ($groupe) => $groupe->pluck('auteur')->unique()->count() === 1)
            ->map(fn ($groupe) => $groupe->first())
            ->values()
            ->all();
    }

    /** « Prénoms NOM », comme ailleurs sur le site. */
    public static function nomComplet(array $donnees): string
    {
        return trim($donnees['prenom'].' '.$donnees['nom']);
    }
}
