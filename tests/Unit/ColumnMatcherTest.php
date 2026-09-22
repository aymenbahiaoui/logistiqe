<?php

namespace Tests\Unit;

use App\Services\Import\ColumnMatcher;
use App\Services\Import\ImportFieldDefinitions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * One test per fuzzy-matching business rule of ColumnMatcher: known FR/EN
 * synonyms, accent/case tolerance, plural tolerance, and remembered
 * company-level mappings taking priority over fresh fuzzy detection.
 */
class ColumnMatcherTest extends TestCase
{
    public static function designationSynonyms(): array
    {
        return [
            ['Désignation'],
            ['Libellé'],
            ['Nom du produit'],
            ['Product name'],
            ['Name'],
            ['Label'],
        ];
    }

    #[DataProvider('designationSynonyms')]
    public function test_matches_known_fr_and_en_synonyms_onto_the_same_field(string $header): void
    {
        $matcher = new ColumnMatcher;
        $fields = ImportFieldDefinitions::fields('produits');

        $mapping = $matcher->suggest([$header], $fields);

        $this->assertSame('designation', $mapping[0], "Header '{$header}' should map to 'designation'");
    }

    public function test_matching_is_accent_and_case_insensitive(): void
    {
        $matcher = new ColumnMatcher;
        $fields = ImportFieldDefinitions::fields('produits');

        $mapping = $matcher->suggest(['RÉFÉRENCE'], $fields);

        $this->assertSame('reference', $mapping[0]);
    }

    public function test_matching_tolerates_simple_plurals(): void
    {
        $matcher = new ColumnMatcher;
        $fields = ImportFieldDefinitions::fields('clients');

        // The "zone" field's synonym list only contains the singular "Zone",
        // but a real spreadsheet might header it "Zones".
        $mapping = $matcher->suggest(['Zones'], $fields);

        $this->assertSame('zone', $mapping[0]);
    }

    public function test_remembered_company_mapping_takes_priority_over_fuzzy_detection(): void
    {
        $matcher = new ColumnMatcher;
        $fields = ImportFieldDefinitions::fields('produits');

        // "Code interne" would not fuzzy-match "reference" on its own, but a
        // company previously told us (via a confirmed mapping) that this
        // exact header means "reference" for them.
        $remembered = [ColumnMatcher::normalize('Code interne') => 'reference'];

        $mapping = $matcher->suggest(['Code interne'], $fields, $remembered);

        $this->assertSame('reference', $mapping[0]);
    }

    public function test_does_not_map_a_header_with_no_reasonable_match(): void
    {
        $matcher = new ColumnMatcher;
        $fields = ImportFieldDefinitions::fields('produits');

        $mapping = $matcher->suggest(['Qzxjkv Wblm'], $fields);

        $this->assertNull($mapping[0]);
    }

    public function test_does_not_assign_two_headers_to_the_same_field(): void
    {
        $matcher = new ColumnMatcher;
        $fields = ImportFieldDefinitions::fields('produits');

        $mapping = $matcher->suggest(['Désignation', 'Libellé'], $fields);

        $assigned = array_filter($mapping, fn ($f) => $f === 'designation');
        $this->assertCount(1, $assigned);
    }
}
