<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Interprète le lien Google Maps saisi par l'administrateur (page Contact).
 *
 * Sont acceptés : le lien court du bouton « Partager » (maps.app.goo.gl), le lien copié
 * depuis la barre d'adresse (avec coordonnées ou nom du lieu) et le lien d'intégration.
 */
class LienGoogleMaps
{
    private const HOTES_COURTS = ['maps.app.goo.gl', 'goo.gl'];

    private const REDIRECTIONS_MAX = 5;

    /** Seuls les domaines de Google Maps sont acceptés (et donc contactés ou intégrés). */
    public static function estUnLienGoogle(string $url): bool
    {
        $parties = parse_url($url);
        $hote = strtolower($parties['host'] ?? '');

        if (! in_array(strtolower($parties['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }

        return in_array($hote, [...self::HOTES_COURTS, 'consent.google.com'], true)
            || preg_match('/^((www|maps)\.)?google\.(com|[a-z]{2}|com?\.[a-z]{2})$/', $hote) === 1;
    }

    public static function estUnLienIntegrable(string $url): bool
    {
        return self::estUnLienGoogle($url)
            && (str_contains($url, '/maps/embed') || str_contains($url, 'output=embed'));
    }

    /** @return array{0:string,1:string}|null [latitude, longitude] */
    public static function coordonnees(string $url): ?array
    {
        $url = rawurldecode($url);
        $nombre = '(-?\d{1,3}\.\d+)';

        // Du plus précis (le repère du lieu) au moins précis (le centre de la vue).
        $motifs = [
            "/!3d{$nombre}!4d{$nombre}/",
            "/[?&](?:q|query|destination|ll|center)={$nombre}\s*,[\s+]*{$nombre}/",
            "#/maps/(?:search|place|dir)/{$nombre},[\s+]*{$nombre}#",
            "/@{$nombre},{$nombre}/",
        ];

        foreach ($motifs as $motif) {
            if (preg_match($motif, $url, $m) && abs((float) $m[1]) <= 90 && abs((float) $m[2]) <= 180) {
                return [$m[1], $m[2]];
            }
        }

        return null;
    }

    public static function nomDuLieu(string $url): ?string
    {
        if (preg_match('#/maps/place/([^/@?]+)#', $url, $m)) {
            $nom = $m[1];
        } else {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $parametres);
            $nom = is_string($parametres['q'] ?? null) ? $parametres['q'] : '';
        }

        $nom = trim(urldecode($nom));

        return $nom === '' || str_starts_with($nom, 'data=') ? null : $nom;
    }

    /** Suit les redirections d'un lien court, uniquement vers des domaines Google. */
    private static function resoudre(string $url): ?string
    {
        for ($i = 0; $i <= self::REDIRECTIONS_MAX; $i++) {
            if (! self::estUnLienGoogle($url)) {
                return null;
            }

            $hote = strtolower((string) parse_url($url, PHP_URL_HOST));

            // Page de consentement (serveurs européens) : l'adresse voulue est dans « continue ».
            if ($hote === 'consent.google.com') {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $parametres);
                $url = (string) ($parametres['continue'] ?? '');

                continue;
            }

            if (! in_array($hote, self::HOTES_COURTS, true)) {
                return $url;
            }

            try {
                $url = Http::withoutRedirecting()->timeout(8)->get($url)->header('Location');
            } catch (\Throwable $e) {
                \Log::error('Lien Google Maps : '.$e->getMessage());

                return null;
            }
        }

        return null;
    }

    /**
     * Transforme la saisie en un lien exploitable par la page Contact,
     * ou null si aucun lieu ne peut en être tiré.
     */
    public static function normaliser(string $url): ?string
    {
        $url = trim($url);

        if (! self::estUnLienGoogle($url)) {
            return null;
        }

        if (self::estUnLienIntegrable($url)) {
            return $url;
        }

        $resolu = self::resoudre($url);

        if ($resolu === null) {
            return null;
        }

        return self::coordonnees($resolu) || self::nomDuLieu($resolu) ? $resolu : null;
    }

    /**
     * Données de la carte de la page Contact. Sans lien exploitable, on cherche l'adresse.
     *
     * @return array{integration:string, itineraire:string}
     */
    public static function carte(?string $lien, string $adresse): array
    {
        $lien = trim((string) $lien);
        $destination = $adresse;
        $integration = null;

        if ($lien !== '' && self::estUnLienGoogle($lien)) {
            if (self::estUnLienIntegrable($lien)) {
                $integration = $lien;
            } elseif ($c = self::coordonnees($lien)) {
                $destination = "{$c[0]},{$c[1]}";
                $integration = "https://www.google.com/maps?q={$destination}&z=17&output=embed";
            } elseif ($nom = self::nomDuLieu($lien)) {
                $destination = $nom;
            }
        }

        return [
            'integration' => $integration ?? 'https://www.google.com/maps?q='.urlencode($destination).'&output=embed',
            'itineraire' => 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($destination),
        ];
    }
}
