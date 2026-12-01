<?php

namespace App\Support;

use App\Models\InfoEcole;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Reconnaît le directeur de l'École dans une liste, à partir du réglage
 * « Nom du Directeur » (Admin → Infos de l'école), pour le placer en tête.
 */
class Directeur
{
    private const TITRES = [
        'PROFESSEUR', 'PROFESSEURE', 'PROF', 'PR', 'DR', 'DOCTEUR', 'TITULAIRE',
        'DES', 'UNIVERSITES', 'MONSIEUR', 'MADAME',
    ];

    /** @param array<int,string> $mots @param array<int,string> $famille */
    private function __construct(private array $mots, private array $famille) {}

    public static function actuel(): self
    {
        $nom = (string) InfoEcole::where('cle', 'nom_directeur')->value('valeur');

        // Le nom de famille est écrit en majuscules (« Cossi Emmanuel HOUNKOU »).
        preg_match_all('/(?<!\p{L})\p{Lu}{2,}(?!\p{L})/u', $nom, $majuscules);

        return new self(self::mots($nom), self::mots(implode(' ', $majuscules[0])));
    }

    /** Vrai si le texte désigne le directeur : même nom de famille et au moins un autre nom commun. */
    public function correspond(?string $personne): bool
    {
        $mots = self::mots((string) $personne);
        $communs = array_intersect($this->mots, $mots);

        return count($communs) >= 2 && array_diff($this->famille, $mots) === [];
    }

    /**
     * Place le directeur en premier sans changer l'ordre des autres éléments.
     *
     * @param  callable(mixed): ?string  $nomDe
     */
    public static function enTete(Collection $elements, callable $nomDe): Collection
    {
        $directeur = self::actuel();

        return $elements->sortBy(fn ($element) => $directeur->correspond($nomDe($element)) ? 0 : 1)->values();
    }

    /** @return array<int,string> */
    private static function mots(string $texte): array
    {
        $mots = preg_split('/[^A-Z]+/', Str::upper(Str::ascii($texte)), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_diff(
            array_filter($mots, fn ($m) => strlen($m) >= 2),
            self::TITRES
        )));
    }
}
