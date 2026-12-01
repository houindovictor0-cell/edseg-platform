<?php

use App\Models\Actualite;
use App\Models\User;
use Database\Seeders\ActualiteSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Actualités d'exemple chargées à l'installation : empreinte du contenu d'origine => titre. */
    private const EXEMPLES = [
        'a056d9abf3ef6bb088508ffb36e5e64b634a26fc' => 'Ouverture des inscriptions en doctorat 2026–2027',
        '227cd966fb11cf131f955a1d40f5ca71b353d06c' => 'Séminaire doctoral — Méthodologie de recherche quantitative en économie',
        '0f44ab603256152507d3e8e9387946d4392b4fe5' => 'Bourse de mobilité — Université de Bordeaux 2026',
        '691dbf569e51e6925213ea1b19176de3e1c15755' => 'Soutenance de thèse — Dr. Kofi Mensah — Gouvernance et performance des PME',
        '19d6a6146b1105e5533b860c59ca17c8c2210d9a' => 'Colloque international — Économie numérique et développement en Afrique',
        'a1304919886bd6cdd61541b43d9cfce569948ca2' => 'Nouveau partenariat avec l\'Université Laval — Programme de cotutelle',
        'a8ae0c5372661c651f1ddfb07394fcf6554baaac' => 'Publication — Trois enseignants-chercheurs de l\'ED-SEG dans une revue SCOPUS',
        'c0be670ec5311c1b9e544adecb7e0f1b6dcc28f0' => 'Offre de financement — Allocations de recherche CAMES 2026',
        '673575b8c4ba2f85336238537fa9773469e40b4c' => 'Ouverture des inscriptions en doctorat 2026-2027',
        '07f59d562b19b4113711fd2accce634eb3f3a962' => 'Séminaire doctoral — Méthodologie de recherche en gestion',
        '0436609d1c553a571fb6615a9d8e434dd95f9f1d' => 'Bourse de mobilité — Université de Bordeaux 2026',
    ];

    /**
     * 1. Dépublie les actualités d'exemple restées telles quelles (rien n'est supprimé ;
     *    une actualité modifiée par l'administrateur est conservée en ligne).
     * 2. Publie le communiqué officiel n°597 s'il n'existe pas déjà.
     * 3. Corrige le pays d'un enseignant (« Lomé » est une ville : Togo).
     */
    public function up(): void
    {
        foreach (self::EXEMPLES as $empreinte => $titre) {
            Actualite::where('titre', $titre)->where('publiee', true)->get()
                ->filter(fn (Actualite $a) => sha1($a->contenu) === $empreinte)
                ->each(fn (Actualite $a) => $a->update(['publiee' => false]));
        }

        $auteur = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();

        if ($auteur) { // Base neuve sans compte : le communiqué viendra d'ActualiteSeeder.
            $communique = ActualiteSeeder::communique();
            Actualite::firstOrCreate(['titre' => $communique['titre']], $communique + ['user_id' => $auteur->id]);
        }

        DB::table('enseignants')->where('nom', 'GNOUFOUGOU')->where('pays', 'Lomé')->update(['pays' => 'Togo']);
    }

    public function down(): void
    {
        // Volontairement vide : les actualités dépubliées restent republiables depuis l'administration.
    }
};
