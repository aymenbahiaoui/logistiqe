<?php

namespace App\Services\Forecasting\Support;

/**
 * Spells out small integers in French ("six", "douze", ...), the way the
 * underperformance message wants it ("...diminuent depuis six semaines.").
 *
 * Only 1-20 are mapped: a decline lasting more than 20 consecutive weeks is
 * an edge case rather than the common path, so beyond that range we fall
 * back to plain digits (e.g. "21 semaines") rather than implementing a full
 * French number-to-words grammar (with its "vingt et un", "quatre-vingts"
 * elision rules) for a cosmetic detail.
 */
final class FrenchNumberWords
{
    private const MOTS = [
        1 => 'une', 2 => 'deux', 3 => 'trois', 4 => 'quatre', 5 => 'cinq',
        6 => 'six', 7 => 'sept', 8 => 'huit', 9 => 'neuf', 10 => 'dix',
        11 => 'onze', 12 => 'douze', 13 => 'treize', 14 => 'quatorze', 15 => 'quinze',
        16 => 'seize', 17 => 'dix-sept', 18 => 'dix-huit', 19 => 'dix-neuf', 20 => 'vingt',
    ];

    public static function semaines(int $n): string
    {
        return self::MOTS[$n] ?? (string) $n;
    }
}
