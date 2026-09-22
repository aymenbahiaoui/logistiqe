<?php

namespace App\Services\Import;

/**
 * Fuzzy-matches a spreadsheet's source column headers onto a target type's
 * expected fields (see ImportFieldDefinitions).
 *
 * The match is a normalized-string comparison, tolerant of accents, case
 * and simple plurals, against the field's known FR/EN synonym list — not a
 * general NLP model. Example: "Désignation", "Libellé" and "Product name"
 * all normalize/compare to the same "designation" field because that
 * field's synonym list literally contains each of them.
 */
class ColumnMatcher
{
    /**
     * Minimum score (0-100) below which a header is left unmapped.
     */
    private const THRESHOLD = 55;

    /**
     * @param  string[]  $headers  raw header labels, in column order
     * @param  array<int, array{field: string, labels_fr: string[], labels_en: string[]}>  $targetFields
     * @param  array<string, string>  $remembered  normalized header label => field, from a previously confirmed
     *                                              company-level mapping (see ImportColumnMapping). Exact matches
     *                                              against this take priority over fresh fuzzy detection.
     * @return array<int, string|null> header index => suggested field (or null if nothing scored above threshold)
     */
    public function suggest(array $headers, array $targetFields, array $remembered = []): array
    {
        $normalizedHeaders = array_map([self::class, 'normalize'], $headers);

        $mapping = array_fill(0, count($headers), null);
        $usedFields = [];

        // 1) Exact hits against the company's remembered mapping.
        foreach ($normalizedHeaders as $index => $normalized) {
            if (isset($remembered[$normalized]) && ! isset($usedFields[$remembered[$normalized]])) {
                $mapping[$index] = $remembered[$normalized];
                $usedFields[$remembered[$normalized]] = true;
            }
        }

        // 2) Fuzzy match everything still unmapped against the field synonym lists.
        $pairs = [];
        foreach ($targetFields as $target) {
            $candidates = array_merge(
                [$target['field']],
                $target['labels_fr'] ?? [],
                $target['labels_en'] ?? []
            );
            $candidatesNormalized = array_unique(array_map([self::class, 'normalize'], $candidates));

            foreach ($normalizedHeaders as $index => $normalized) {
                if ($mapping[$index] !== null || $normalized === '') {
                    continue;
                }

                $best = 0;
                foreach ($candidatesNormalized as $candidate) {
                    $best = max($best, self::similarity($normalized, $candidate));
                }

                if ($best > 0) {
                    $pairs[] = [$index, $target['field'], $best];
                }
            }
        }

        usort($pairs, fn (array $a, array $b) => $b[2] <=> $a[2]);

        foreach ($pairs as [$index, $field, $score]) {
            if ($score < self::THRESHOLD) {
                continue;
            }
            if ($mapping[$index] !== null || isset($usedFields[$field])) {
                continue;
            }
            $mapping[$index] = $field;
            $usedFields[$field] = true;
        }

        return $mapping;
    }

    /**
     * Lower-case, accent-stripped, alphanumeric-only, naive-singularized.
     */
    public static function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if ($transliterated !== false) {
            $value = $transliterated;
        }
        $value = preg_replace('/[^a-z0-9]+/', '', $value) ?? '';

        if (strlen($value) > 3 && str_ends_with($value, 's')) {
            $value = substr($value, 0, -1);
        }

        return $value;
    }

    /**
     * Similarity score between two already-normalized strings, 0-100.
     */
    public static function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0;
        }
        if ($a === $b) {
            return 100;
        }
        if (str_contains($a, $b) || str_contains($b, $a)) {
            return 90;
        }

        similar_text($a, $b, $percent);

        return $percent;
    }
}
