<?php
// app/Models/Document.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    /** Catégories affichées sur la page publique « Textes et Arrêtés ». */
    public const CATEGORIES_TEXTES = ['arrete', 'texte'];

    public function estUnTexteOfficiel(): bool
    {
        return in_array($this->categorie, self::CATEGORIES_TEXTES, true);
    }

    protected $fillable = [
        'titre', 'description', 'fichier',
        'categorie', 'type_resultat', 'annee',
        'acces', 'telechargements'
    ];

    public function getFichierUrlAttribute(): string
    {
        return asset('storage/' . $this->fichier);
    }

    public static function labelTypeResultat(?string $type): string
    {
        return match ($type) {
            'preselection' => 'Résultats de présélection',
            'test_prepa'   => 'Résultats du test de cours préparatoire',
            'annuel'       => 'Résultats annuels des doctorants',
            default        => 'Résultat',
        };
    }
}

