<?php

namespace App\Services\Forecasting\Support;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Formats a date as "d MMMM" in French (e.g. "15 octobre"), the way the
 * stockout-risk message needs it (see StockoutRiskComposer).
 *
 * Deliberately NOT using Carbon's ->translatedFormat() / ->locale('fr'):
 * that depends on the intl extension and a French locale/CLDR data actually
 * being available in the runtime, which is an environment assumption we
 * don't want this feature's core message to silently break on. A small
 * static month-name map is a few lines of code and can never fail at
 * runtime for the wrong reason.
 */
final class FrenchDateFormatter
{
    private const MOIS = [
        1 => 'janvier',
        2 => 'février',
        3 => 'mars',
        4 => 'avril',
        5 => 'mai',
        6 => 'juin',
        7 => 'juillet',
        8 => 'août',
        9 => 'septembre',
        10 => 'octobre',
        11 => 'novembre',
        12 => 'décembre',
    ];

    /**
     * Formats as "d MMMM", e.g. "15 octobre" — no leading zero on the day,
     * matching how a French speaker would actually write the date.
     */
    public static function jourMois(DateTimeInterface $date): string
    {
        $jour = (int) $date->format('j');
        $mois = self::MOIS[(int) $date->format('n')];

        return "{$jour} {$mois}";
    }

    /**
     * Renders a deadline the way the alerts feature displays `echeance`
     * everywhere (French sentences and Inertia pages alike): "cette semaine"
     * when the date falls within 7 days from $reference (today by default),
     * "avant le {jourMois}" otherwise. A date strictly in the past is also
     * rendered as "cette semaine" (it's due now, not further out) rather
     * than a confusing negative-day phrasing.
     */
    public static function echeanceRelative(DateTimeInterface $date, ?DateTimeInterface $reference = null): string
    {
        $reference ??= new DateTimeImmutable;

        $refMinuit = (new DateTimeImmutable($reference->format('Y-m-d')))->getTimestamp();
        $dateMinuit = (new DateTimeImmutable($date->format('Y-m-d')))->getTimestamp();
        $jours = (int) round(($dateMinuit - $refMinuit) / 86400);

        return $jours <= 7 ? 'cette semaine' : 'avant le '.self::jourMois($date);
    }
}
