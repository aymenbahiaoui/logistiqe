<?php

namespace Tests\Unit\Services\Geographie;

use App\Services\Geographie\ZoneNormalizer;
use PHPUnit\Framework\TestCase;

class ZoneNormalizerTest extends TestCase
{
    private ZoneNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new ZoneNormalizer();
    }

    /**
     * @dataProvider aliasProvider
     */
    public function test_known_aliases_normalize_to_the_canonical_spelling(string $brut, string $attendu): void
    {
        $this->assertSame($attendu, $this->normalizer->normaliser($brut));
    }

    public static function aliasProvider(): array
    {
        return [
            ['Casa', 'Casablanca'],
            ['CASABLANCA', 'Casablanca'],
            ['  casablanca  ', 'Casablanca'],
            ['Marrakesh', 'Marrakech'],
            ['MARRAKECH', 'Marrakech'],
            ['Fes', 'Fès'],
            ['fez', 'Fès'],
            ['Tangier', 'Tanger'],
            ['tanger', 'Tanger'],
            ['dar bouazza', 'Dar Bouazza'],
        ];
    }

    public function test_an_unknown_value_is_never_rejected_only_case_normalized(): void
    {
        $this->assertSame('Imouzzer Kandar', $this->normalizer->normaliser('IMOUZZER KANDAR'));
    }

    public function test_internal_whitespace_is_collapsed_before_alias_lookup(): void
    {
        // "Dar Bouazza" is a genuine two-word alias entry — extra internal
        // spacing must still resolve to it, not fall through as unrecognized.
        $this->assertSame('Dar Bouazza', $this->normalizer->normaliser('Dar   Bouazza'));
    }

    public function test_resoudre_prefers_zone_client_over_everything_else(): void
    {
        $resultat = $this->normalizer->resoudre('Maarif', 'Autre Zone', 'Rabat');

        $this->assertSame('Maarif', $resultat);
    }

    public function test_resoudre_falls_back_to_zone_de_la_vente_when_zone_client_is_blank(): void
    {
        $resultat = $this->normalizer->resoudre(null, 'casa', 'Rabat');

        $this->assertSame('Casablanca', $resultat);
    }

    public function test_resoudre_falls_back_to_ville_client_when_both_zones_are_blank(): void
    {
        $resultat = $this->normalizer->resoudre(null, null, 'tanger');

        $this->assertSame('Tanger', $resultat);
    }

    public function test_resoudre_falls_back_to_zone_non_renseignee_when_a_customer_has_nothing_at_all(): void
    {
        $resultat = $this->normalizer->resoudre(null, null, null);

        $this->assertSame(ZoneNormalizer::ZONE_NON_RENSEIGNEE, $resultat);
    }

    public function test_resoudre_treats_blank_strings_the_same_as_null(): void
    {
        $resultat = $this->normalizer->resoudre('   ', '', 'Agadir');

        $this->assertSame('Agadir', $resultat);
    }
}
