<?php

namespace App\Console\Commands;

use App\Helpers\Logger;
use App\Services\DoctorantImporter;
use Illuminate\Console\Command;

class ImportDoctorants extends Command
{
    protected $signature = 'edseg:import-doctorants
                            {fichier? : Chemin du CSV (défaut : storage/app/imports/doctorants.csv)}
                            {--annee-academique=2024 : Année de début de l\'année académique des listes (2024 pour 2024-2025)}
                            {--dry-run : Simule l\'import sans rien écrire en base}
                            {--update : Met à jour les doctorants déjà importés (sinon ils sont ignorés)}';

    protected $description = 'Importe les listes officielles de doctorants (1re, 2e, 3e année) depuis un CSV';

    public function handle(): int
    {
        $fichier = $this->argument('fichier') ?? storage_path('app/imports/doctorants.csv');
        $simulation = (bool) $this->option('dry-run');

        try {
            $rows = DoctorantImporter::lireCsv($fichier);
            $rapport = (new DoctorantImporter)->importer(
                $rows,
                (int) $this->option('annee-academique'),
                $simulation,
                (bool) $this->option('update'),
            );
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info(($simulation ? '[SIMULATION] ' : '').count($rows).' lignes lues.');
        $this->table(['Créés', 'Mis à jour', 'Déjà présents (ignorés)'], [[$rapport['crees'], $rapport['mis_a_jour'], $rapport['ignores']]]);

        $this->avertir('Encadreurs INTROUVABLES (directeur_id laissé vide)', array_map(
            fn ($nom, $n) => "{$nom} ({$n} doctorant(s))", array_keys($rapport['introuvables']), $rapport['introuvables']
        ));
        $this->avertir('Encadreurs AMBIGUS (directeur_id laissé vide)', array_map(
            fn ($nom, $n) => "{$nom} ({$n} doctorant(s))", array_keys($rapport['ambigus']), $rapport['ambigus']
        ));
        $this->avertir('Prénom d\'encadreur différent de la fiche enseignant (rapprochement fait sur le nom)', $rapport['prenoms_differents']);
        $this->avertir('Doctorants sans prénom identifiable', $rapport['sans_prenom']);

        if (! $simulation && ($rapport['crees'] + $rapport['mis_a_jour']) > 0) {
            Logger::log(
                'Import des listes officielles de doctorants',
                'Doctorant',
                null,
                "{$rapport['crees']} créé(s), {$rapport['mis_a_jour']} mis à jour (fichier : ".basename($fichier).')'
            );
        }

        return self::SUCCESS;
    }

    /** @param array<int,string> $lignes */
    private function avertir(string $titre, array $lignes): void
    {
        if ($lignes === []) {
            return;
        }

        $this->newLine();
        $this->warn($titre.' :');
        foreach ($lignes as $ligne) {
            $this->line('  - '.$ligne);
        }
    }
}
