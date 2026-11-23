<?php

namespace App\Services;

use App\Models\Doctorant;
use App\Models\Enseignant;
use App\Models\Mention;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importe les listes officielles de doctorants (CSV transcrit depuis les PDF de l'école).
 *
 * Colonnes attendues (séparateur « | ») :
 *   annee_etude|option|ordre|nom_prenoms|encadreur|co_encadreur|provenance
 */
class DoctorantImporter
{
    public const COLONNES = ['annee_etude', 'option', 'ordre', 'nom_prenoms', 'encadreur', 'co_encadreur', 'provenance'];

    /** Numéro de l'acte officiel (31/03/2026) pour chaque couple (année d'étude, option). */
    private const ACTES = [
        '1-gestion' => 93, '2-gestion' => 94, '3-gestion' => 95,
        '1-economie' => 96, '2-economie' => 97, '3-economie' => 98,
    ];

    private const MOTS_IGNORES = ['PR', 'PROF', 'PROFESSEUR', 'DR', 'MR', 'MME'];

    /** @var Collection<int, array{model: Enseignant, nom: array<int,string>, prenom: array<int,string>}> */
    private Collection $enseignants;

    /** @var array<string,int> code mention (ECO/GES) => id */
    private array $mentions;

    public function __construct()
    {
        $this->enseignants = Enseignant::all()->map(fn (Enseignant $e) => [
            'model' => $e,
            'nom' => self::tokens($e->nom),
            'prenom' => self::tokens($e->prenom),
        ]);

        $this->mentions = Mention::pluck('id', 'code')->all();
    }

    /**
     * Lit le CSV et renvoie la liste des lignes associatives.
     *
     * @return array<int, array<string,string>>
     */
    public static function lireCsv(string $chemin): array
    {
        if (! is_file($chemin)) {
            throw new \InvalidArgumentException("Fichier introuvable : {$chemin}");
        }

        $lignes = file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $entete = array_map('trim', explode('|', ltrim(array_shift($lignes) ?? '', "\xEF\xBB\xBF")));

        if ($entete !== self::COLONNES) {
            throw new \InvalidArgumentException(
                'En-tête invalide. Attendu : '.implode('|', self::COLONNES).' — reçu : '.implode('|', $entete)
            );
        }

        $rows = [];
        foreach ($lignes as $n => $ligne) {
            $cells = array_map('trim', explode('|', $ligne));
            if (count($cells) !== count(self::COLONNES)) {
                throw new \InvalidArgumentException('Ligne '.($n + 2).' : '.count(self::COLONNES).' colonnes attendues, '.count($cells).' trouvées.');
            }
            $rows[] = array_combine(self::COLONNES, $cells);
        }

        return $rows;
    }

    /**
     * Sépare « NOM Prénoms » en [nom, prénom].
     * Un mot est un NOM s'il n'a aucune minuscule et plus d'une lettre (les initiales « A. », « A.I.C. » sont des prénoms).
     *
     * @return array{0:string,1:string}
     */
    public static function decouperNom(string $complet): array
    {
        $noms = [];
        $prenoms = [];

        foreach (preg_split('/\s+/u', trim($complet)) as $mot) {
            // Initiale seule (« A »), ou série d'initiales pointées (« A. », « A.I.C. »)
            $estInitiale = (bool) preg_match('/^\p{Lu}\.?$/u', $mot) || str_contains($mot, '.');
            $aMinuscule = (bool) preg_match('/\p{Ll}/u', $mot);

            if ($estInitiale || $aMinuscule) {
                $prenoms[] = $mot;
            } else {
                $noms[] = $mot;
            }
        }

        if ($noms === []) {
            return [trim($complet), ''];
        }

        return [implode(' ', $noms), implode(' ', $prenoms)];
    }

    /**
     * Retrouve l'enseignant correspondant à un nom d'encadreur écrit librement.
     *
     * @return array{0:?Enseignant,1:string} statut : ok | prenom_different | ambigu | introuvable
     */
    public function trouverEnseignant(string $texte): array
    {
        $mots = array_values(array_diff(self::tokens($texte), self::MOTS_IGNORES));

        $candidats = [];
        foreach ($this->enseignants as $e) {
            $score = count(array_intersect($e['nom'], $mots));
            if ($score > 0) {
                $candidats[] = $e + ['score' => $score];
            }
        }

        if ($candidats === []) {
            return [null, 'introuvable'];
        }

        $max = max(array_column($candidats, 'score'));
        $candidats = array_values(array_filter($candidats, fn ($c) => $c['score'] === $max));

        if (count($candidats) > 1) {
            foreach ($candidats as &$c) {
                $c['prenom_score'] = count(array_intersect($c['prenom'], $mots));
            }
            unset($c);
            $maxPrenom = max(array_column($candidats, 'prenom_score'));
            $candidats = array_values(array_filter($candidats, fn ($c) => $c['prenom_score'] === $maxPrenom));

            if (count($candidats) > 1 || $maxPrenom === 0) {
                return [null, 'ambigu'];
            }
        }

        $choisi = $candidats[0];
        $restants = array_diff($mots, $choisi['nom']);
        $prenomOk = $restants === [] || array_intersect($choisi['prenom'], $mots) !== [];

        return [$choisi['model'], $prenomOk ? 'ok' : 'prenom_different'];
    }

    public static function matricule(int $anneeInscription, string $option, int $ordre): string
    {
        $code = $option === 'economie' ? 'ECO' : 'GES';

        return sprintf('EDSEG-%d-%s-%03d', $anneeInscription, $code, $ordre);
    }

    /**
     * @param  array<int, array<string,string>>  $rows
     * @return array{crees:int, mis_a_jour:int, ignores:int, introuvables:array<string,int>, ambigus:array<string,int>, prenoms_differents:array<int,string>, sans_prenom:array<int,string>}
     */
    public function importer(array $rows, int $anneeAcademique = 2024, bool $simulation = false, bool $miseAJour = false): array
    {
        $rapport = [
            'crees' => 0, 'mis_a_jour' => 0, 'ignores' => 0,
            'introuvables' => [], 'ambigus' => [], 'prenoms_differents' => [], 'sans_prenom' => [],
        ];

        $traiter = function () use ($rows, $anneeAcademique, $simulation, $miseAJour, &$rapport) {
            foreach ($rows as $row) {
                $option = $row['option'];
                $anneeEtude = (int) $row['annee_etude'];

                if (! in_array($option, ['economie', 'gestion'], true) || ! in_array($anneeEtude, [1, 2, 3], true)) {
                    throw new \InvalidArgumentException("Ligne invalide (option/année d'étude) : {$row['nom_prenoms']}");
                }

                $codeMention = $option === 'economie' ? 'ECO' : 'GES';
                if (! isset($this->mentions[$codeMention])) {
                    throw new \RuntimeException("Mention {$codeMention} absente de la base.");
                }

                [$nom, $prenom] = self::decouperNom($row['nom_prenoms']);
                if ($prenom === '') {
                    $rapport['sans_prenom'][] = $row['nom_prenoms'];
                }

                [$enseignant, $statut] = $this->trouverEnseignant($row['encadreur']);
                match ($statut) {
                    'introuvable' => $rapport['introuvables'][$row['encadreur']] = ($rapport['introuvables'][$row['encadreur']] ?? 0) + 1,
                    'ambigu' => $rapport['ambigus'][$row['encadreur']] = ($rapport['ambigus'][$row['encadreur']] ?? 0) + 1,
                    'prenom_different' => $rapport['prenoms_differents'][] = "{$row['nom_prenoms']} : « {$row['encadreur']} » ≠ {$enseignant->prenom} {$enseignant->nom}",
                    default => null,
                };

                $anneeInscription = $anneeAcademique - ($anneeEtude - 1);
                $matricule = self::matricule($anneeInscription, $option, (int) $row['ordre']);
                $acte = self::ACTES["{$anneeEtude}-{$option}"];

                $donnees = [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'mention_id' => $this->mentions[$codeMention],
                    'annee_etude' => $anneeEtude,
                    'annee_inscription' => $anneeInscription,
                    'directeur_id' => $enseignant?->id,
                    'co_encadreur' => $row['co_encadreur'] ?: null,
                    'provenance' => $row['provenance'] ?: null,
                ];

                $existant = Doctorant::where('matricule', $matricule)->first();

                if ($existant) {
                    if (! $miseAJour) {
                        $rapport['ignores']++;

                        continue;
                    }
                    if (! $simulation) {
                        $existant->update($donnees);
                    }
                    $rapport['mis_a_jour']++;

                    continue;
                }

                if (! $simulation) {
                    Doctorant::create($donnees + [
                        'matricule' => $matricule,
                        'statut' => 'actif',
                        'notes' => "Source : liste officielle n°{$acte}/UAC/ED-SEG/D/DA/SA du 31/03/2026 (n° d'ordre {$row['ordre']}).",
                    ]);
                }
                $rapport['crees']++;
            }
        };

        $simulation ? $traiter() : DB::transaction($traiter);

        return $rapport;
    }

    /** @return array<int,string> mots normalisés (ASCII, majuscules, sans ponctuation, ≥ 2 lettres) */
    private static function tokens(?string $texte): array
    {
        $texte = Str::upper(Str::ascii((string) $texte));
        $mots = preg_split('/[^A-Z]+/', $texte, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter($mots, fn ($m) => strlen($m) >= 2));
    }
}
