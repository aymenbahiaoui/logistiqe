<?php

namespace App\Services\Commercial\Results;

/**
 * Output of App\Services\Commercial\AbsorptionAnalyzer — whether a declining
 * scope's lost volume appears largely offset by growth elsewhere in the
 * portfolio (a customer likely switched to a similar reference rather than
 * genuinely buying less), and how much of it.
 *
 * `pourcentage` is null only when there was nothing to compare (no decline,
 * or no sibling growth at all) — see the analyzer. This is purely an
 * ANNOTATION: it never changes the underlying sous-performance detection or
 * the recommended action, only adds context for the reader to judge whether
 * the situation is a genuine loss or an internal shift.
 */
final readonly class AbsorptionResult
{
    public function __construct(
        public bool $absorbee,
        public ?float $pourcentage,
    ) {}
}
