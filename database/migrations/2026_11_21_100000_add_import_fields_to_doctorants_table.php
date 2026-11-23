<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prépare l'import des listes officielles de doctorants :
     *  - `specialite` devient nullable (les listes ne donnent que l'option Économie / Gestion) ;
     *  - `matricule` devient nullable (les listes n'en contiennent pas) ;
     *  - nouvelles colonnes : mention, année d'étude, co-encadreur (texte libre, certains
     *    co-encadreurs ne sont pas dans la table enseignants) et provenance.
     */
    public function up(): void
    {
        Schema::table('doctorants', function (Blueprint $table) {
            $table->string('specialite')->nullable()->change();
            $table->string('matricule')->nullable()->change();
        });

        Schema::table('doctorants', function (Blueprint $table) {
            $table->foreignId('mention_id')->nullable()->after('specialite_id')
                ->constrained('mentions')->nullOnDelete();
            $table->unsignedTinyInteger('annee_etude')->nullable()->after('annee_inscription');
            $table->string('co_encadreur')->nullable()->after('directeur_id');
            $table->string('provenance')->nullable()->after('co_encadreur');
        });
    }

    public function down(): void
    {
        Schema::table('doctorants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mention_id');
            $table->dropColumn(['annee_etude', 'co_encadreur', 'provenance']);
        });

        // Les colonnes `specialite` et `matricule` restent nullables : les remettre en NOT NULL
        // échouerait dès qu'un doctorant importé existe.
    }
};
