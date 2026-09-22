<?php

namespace Tests\Unit;

use App\Services\Import\RowValidator;
use Tests\TestCase;

/**
 * One test per RowValidator business rule: rejecting a bad numeric field,
 * rejecting an unresolvable foreign natural-key reference, and flagging a
 * duplicate row via the per-type natural key. Lookups are built by hand
 * here (no DB needed) since validateMappedRow()/run() only depend on the
 * lookup arrays, not on how they were sourced.
 */
class RowValidatorTest extends TestCase
{
    public function test_rejects_a_row_with_an_invalid_numeric_field(): void
    {
        $validator = new RowValidator;

        $result = $validator->validateMappedRow('produits', [
            'reference' => 'REF-1',
            'designation' => 'Produit test',
            'gamme' => 'Alimentaire',
            'marque' => 'MarqueX',
            'unite' => 'unité',
            'prix_achat' => 'abc',
            'prix_vente' => '15',
        ], ['suppliers' => []]);

        $this->assertNotEmpty($result['errors']);
        $this->assertTrue(
            collect($result['errors'])->contains(fn ($e) => str_contains($e, "prix d'achat 'abc' est invalide")),
            'Expected an error about the invalid prix_achat, got: '.implode(' | ', $result['errors'])
        );
    }

    public function test_rejects_a_row_with_an_unresolvable_foreign_natural_key(): void
    {
        $validator = new RowValidator;

        $result = $validator->validateMappedRow('ventes', [
            'reference_produit' => 'INCONNU',
            'date_vente' => '2026-01-05',
            'quantite' => '3',
            'montant' => '150',
            'ville' => 'Casablanca',
            'zone' => 'Nord',
            'canal' => 'Boutique',
        ], ['products' => [], 'customers' => []]);

        $this->assertTrue(
            collect($result['errors'])->contains(fn ($e) => str_contains($e, "produit 'INCONNU' n'existe pas")),
            'Expected an error about the unresolvable product reference, got: '.implode(' | ', $result['errors'])
        );
    }

    public function test_flags_a_duplicate_row_via_the_natural_key_without_rejecting_it(): void
    {
        $validator = new RowValidator;

        $mapping = [
            'reference_produit' => 0,
            'date_vente' => 1,
            'quantite' => 2,
            'montant' => 3,
            'ville' => 4,
            'zone' => 5,
            'canal' => 6,
        ];

        $rows = [
            2 => ['REF-1', '2026-01-05', '3', '150', 'Casablanca', 'Nord', 'Boutique'],
            3 => ['REF-1', '2026-01-05', '3', '150', 'Casablanca', 'Nord', 'Boutique'],
            4 => ['REF-1', '2026-01-06', '1', '50', 'Casablanca', 'Nord', 'Boutique'],
        ];

        $lookups = ['products' => ['ref-1' => 1], 'customers' => []];

        $report = $validator->run('ventes', $mapping, $rows, $lookups);

        $this->assertSame(3, $report['total']);
        $this->assertSame(3, $report['valides']);
        $this->assertSame(0, $report['rejetees']);
        $this->assertSame(1, $report['doublons']);
    }
}
