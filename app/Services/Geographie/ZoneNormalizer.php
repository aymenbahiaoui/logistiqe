<?php

namespace App\Services\Geographie;

/**
 * Cleans up the free-text city/zone values manually entered across
 * `customers`/`sales` ("Casa", "CASABLANCA", "  casablanca ", "Marrakesh")
 * into one consistent label per real place — pure PHP, no Eloquent.
 *
 * An UNKNOWN value is never rejected or dropped: it's kept, just with
 * whitespace/case/accent-consistent normalization applied — see
 * `normaliser()`. Only values this class actually recognizes (the alias
 * dictionary below) get remapped to a canonical spelling.
 */
final class ZoneNormalizer
{
    public const ZONE_NON_RENSEIGNEE = 'Zone non renseignée';

    /**
     * Alias key => canonical spelling. Keys are matched against the
     * ACCENT-STRIPPED, LOWERCASED input (see `cleAlias()`), so "Casa",
     * "casa", "CASA" and "Cãsa" all match the same "casa" key.
     */
    private const ALIASES = [
        'casa' => 'Casablanca',
        'casablanca' => 'Casablanca',
        'dar bouazza' => 'Dar Bouazza',
        'rabat' => 'Rabat',
        'sale' => 'Salé',
        'sla' => 'Salé',
        'marrakech' => 'Marrakech',
        'marrakesh' => 'Marrakech',
        'fes' => 'Fès',
        'fez' => 'Fès',
        'tanger' => 'Tanger',
        'tangier' => 'Tanger',
        'tanja' => 'Tanger',
        'agadir' => 'Agadir',
        'meknes' => 'Meknès',
        'meknès' => 'Meknès',
        'oujda' => 'Oujda',
        'kenitra' => 'Kénitra',
        'kénitra' => 'Kénitra',
        'tetouan' => 'Tétouan',
        'tétouan' => 'Tétouan',
        'safi' => 'Safi',
        'el jadida' => 'El Jadida',
        'eljadida' => 'El Jadida',
        'nador' => 'Nador',
        'beni mellal' => 'Béni Mellal',
        'benimellal' => 'Béni Mellal',
        'khouribga' => 'Khouribga',
        'essaouira' => 'Essaouira',
        'ouarzazate' => 'Ouarzazate',
        'laayoune' => 'Laâyoune',
        'dakhla' => 'Dakhla',
        'settat' => 'Settat',
        'berrechid' => 'Berrechid',
        'mohammedia' => 'Mohammedia',
        'guelmim' => 'Guelmim',
        'taza' => 'Taza',
        'larache' => 'Larache',
    ];

    /**
     * Applies the resolution rule (Prompt 21 §1): zone du client, sinon
     * zone de la vente, sinon ville du client, sinon `ZONE_NON_RENSEIGNEE`
     * — the first non-blank value wins, then gets normalized. The literal
     * "no data at all" fallback is counted separately by callers (never
     * silently merged with a real, if unrecognized, place name).
     */
    public function resoudre(?string $zoneClient, ?string $zoneVente, ?string $villeClient): string
    {
        foreach ([$zoneClient, $zoneVente, $villeClient] as $candidat) {
            $valeur = $this->str($candidat);

            if ($valeur !== null) {
                return $this->normaliser($valeur);
            }
        }

        return self::ZONE_NON_RENSEIGNEE;
    }

    /**
     * Trims, collapses internal whitespace, and either maps to the known
     * canonical spelling (accent/case-insensitive lookup) or, for an
     * unrecognized value, title-cases it so at least "CASABLANCA"/
     * "casablanca" style case noise doesn't fragment an otherwise-identical
     * unknown place into several buckets.
     */
    public function normaliser(string $brut): string
    {
        $propre = trim(preg_replace('/\s+/u', ' ', $brut));

        if ($propre === '') {
            return self::ZONE_NON_RENSEIGNEE;
        }

        $cle = $this->cleAlias($propre);

        return self::ALIASES[$cle] ?? $this->titleCase($propre);
    }

    private function str(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $s = trim($raw);

        return $s === '' ? null : $s;
    }

    /**
     * Accent-stripped, lowercased lookup key — "Marrakesh", "MARRAKECH" and
     * "marrâkech" all normalize to the same "marrakech"/"marrakesh" style
     * key so the alias table only needs one entry per real spelling
     * variant, not one per case/accent combination.
     */
    private function cleAlias(string $valeur): string
    {
        $sansAccents = strtr($valeur, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
            'À' => 'a', 'Â' => 'a', 'Ä' => 'a', 'Á' => 'a',
            'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
            'Î' => 'i', 'Ï' => 'i',
            'Ô' => 'o', 'Ö' => 'o',
            'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
            'Ç' => 'c',
        ]);

        return mb_strtolower($sansAccents);
    }

    private function titleCase(string $valeur): string
    {
        return mb_convert_case($valeur, MB_CASE_TITLE, 'UTF-8');
    }
}
