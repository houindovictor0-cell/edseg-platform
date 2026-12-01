<?php

namespace Tests\Feature;

use App\Models\Bourse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pagesPubliques(): array
    {
        return [
            'accueil' => ['/'],
            'presentation' => ['/ecole-doctorale/presentation'],
            'missions' => ['/ecole-doctorale/missions'],
            'mot du directeur' => ['/ecole-doctorale/mot-du-directeur'],
            'organisation' => ['/ecole-doctorale/organisation'],
            'organisation (ancien)' => ['/ecole/organisation'],
            'partenaires' => ['/ecole-doctorale/partenaires'],
            'programme' => ['/formation/programme'],
            'encadrement' => ['/formation/encadrement'],
            'seminaires' => ['/formation/seminaires'],
            'filieres' => ['/formation/filieres'],
            'conditions' => ['/admission/conditions'],
            'candidature' => ['/admission/candidature'],
            'calendrier' => ['/admission/calendrier'],
            'axes' => ['/recherche/axes'],
            'laboratoires' => ['/recherche/laboratoires'],
            'projets' => ['/recherche/projets'],
            'theses' => ['/recherche/theses'],
            'ethique' => ['/recherche/ethique'],
            'national' => ['/cooperation/national'],
            'international' => ['/cooperation/international'],
            'mobilite' => ['/cooperation/mobilite'],
            'actualites' => ['/actualites'],
            'textes et arretes' => ['/textes-et-arretes'],
            'contact' => ['/contact'],
        ];
    }

    #[DataProvider('pagesPubliques')]
    public function test_page_publique_accessible_sans_connexion(string $url): void
    {
        $this->get($url)->assertOk();
    }

    private function bourse(bool $active): Bourse
    {
        return Bourse::create([
            'titre' => 'Bourse de test',
            'description' => 'Description',
            'organisme' => 'Organisme',
            'date_limite' => now()->addMonth(),
            'type' => 'mobilite',
            'active' => $active,
        ]);
    }

    public function test_detail_bourse_est_public(): void
    {
        $bourse = $this->bourse(true);

        // Régression : ces routes étaient déclarées sous /admin (donc inaccessibles aux visiteurs).
        $this->assertSame(url('/cooperation/mobilite/'.$bourse->id), route('cooperation.bourse', $bourse->id));
        $this->get(route('cooperation.bourse', $bourse->id))->assertOk()->assertSee('Bourse de test');
        $this->get(route('cooperation.mobilite'))->assertOk()->assertSee('Bourse de test');
    }

    public function test_bourse_inactive_renvoie_404(): void
    {
        $bourse = $this->bourse(false);

        $this->get(route('cooperation.bourse', $bourse->id))->assertNotFound();
    }

    public function test_les_noms_de_routes_sont_uniques(): void
    {
        $doublons = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($r) => $r->getName())
            ->filter()
            ->countBy()
            ->filter(fn ($n) => $n > 1)
            ->keys()
            ->all();

        $this->assertSame([], $doublons, 'Noms de routes dupliqués (route:cache échouerait).');
    }
}
