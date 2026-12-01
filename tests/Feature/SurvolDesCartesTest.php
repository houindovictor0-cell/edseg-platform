<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Toutes les cartes du site public partagent le même effet de survol, sobre. */
class SurvolDesCartesTest extends TestCase
{
    public static function anciensEffets(): array
    {
        return [
            'aplat de couleur' => '/class="[^"]*hover:bg-\[#(0B6E33|CE1126|003366)\][^"]*(block|group)[^"]*transition-all/',
            'ombre isolée' => '/hover:shadow-md/',
            'bordure de carte isolée' => '/(?<![\w-])(border|border-gray-200)[^"]*hover:border-\[#0B6E33\] transition-colors/',
            'soulèvement isolé' => '/hover:-translate-y/',
        ];
    }

    public function test_aucune_page_publique_ne_garde_un_ancien_effet_de_carte(): void
    {
        $vues = [...glob(resource_path('views/pages/*.blade.php')), ...glob(resource_path('views/pages/*/*.blade.php'))];
        $this->assertNotEmpty($vues);

        foreach ($vues as $vue) {
            $contenu = file_get_contents($vue);
            foreach (self::anciensEffets() as $nom => $motif) {
                $this->assertDoesNotMatchRegularExpression($motif, $contenu, "{$nom} : {$vue}");
            }
        }
    }

    public function test_les_pages_a_cartes_utilisent_le_style_commun(): void
    {
        foreach ([
            'pages/accueil', 'pages/actualites/index', 'pages/admission/calendrier', 'pages/cooperation/mobilite',
            'pages/cooperation/partenaire-detail', 'pages/ecole/presentation', 'pages/formation/encadrement',
            'pages/formation/filieres', 'pages/formation/filiere-detail', 'pages/formation/programme',
            'pages/formation/seminaires', 'pages/recherche/axes', 'pages/recherche/ethique', 'pages/recherche/theses',
            'components/grille-partenaires',
        ] as $vue) {
            $this->assertMatchesRegularExpression(
                '/carte-survol|carte-levee|ligne-survol/',
                file_get_contents(resource_path("views/{$vue}.blade.php")),
                $vue
            );
        }
    }
}
