<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Anciennes photos d'origine => illustrations du sujet. */
    private const IMAGES = [
        'axe-1-dev-eco' => 'developpement',
        'axe-2-management' => 'management',
        'axe-3-finance' => 'finance',
        'axe-4-environnement' => 'environnement',
        'axe-5-politiques-publiques' => 'politiques-publiques',
        'axe-6-commerce-international' => 'commerce-international',
        'axe-7-entrepreneuriat' => 'entrepreneuriat-numerique',
        'axe-8-comptabilite' => 'comptabilite-audit',
    ];

    /** Seules les photos d'origine sont remplacées : une image envoyée par l'administrateur est conservée. */
    public function up(): void
    {
        foreach (self::IMAGES as $ancienne => $illustration) {
            DB::table('axes_recherche')
                ->where('image', "images/axes/{$ancienne}.jpg")
                ->update(['image' => "images/axes/illustrations/{$illustration}.svg", 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (self::IMAGES as $ancienne => $illustration) {
            DB::table('axes_recherche')
                ->where('image', "images/axes/illustrations/{$illustration}.svg")
                ->update(['image' => "images/axes/{$ancienne}.jpg"]);
        }
    }
};
