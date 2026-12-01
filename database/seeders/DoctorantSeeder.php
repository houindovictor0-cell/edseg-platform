<?php

namespace Database\Seeders;

use App\Services\DoctorantImporter;
use Illuminate\Database\Seeder;

/**
 * Charge les listes officielles de doctorants (31 mars 2026).
 * Ces données personnelles ne sont pas versionnées : le fichier
 * storage/app/imports/doctorants.csv doit être déposé sur la machine.
 */
class DoctorantSeeder extends Seeder
{
    public function __construct(private ?string $fichier = null) {}

    public function run(): void
    {
        $fichier = $this->fichier ?? storage_path('app/imports/doctorants.csv');

        if (! is_file($fichier)) {
            $this->command?->warn("Doctorants non chargés : fichier absent ({$fichier}). Déposez-le puis lancez : php artisan edseg:import-doctorants");

            return;
        }

        $rapport = (new DoctorantImporter)->importer(DoctorantImporter::lireCsv($fichier));

        $this->command?->info("{$rapport['crees']} doctorants créés, {$rapport['ignores']} déjà présents.");
    }
}
