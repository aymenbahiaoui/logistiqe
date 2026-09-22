<?php

namespace App\Enums;

/**
 * A zone's classification versus its comparison window(s) — see
 * App\Services\Geographie\ZoneAnalyzer.
 */
enum DynamiqueZone: string
{
    case Croissance = 'croissance';
    case Stable = 'stable';
    case Recul = 'recul';

    public function label(): string
    {
        return match ($this) {
            self::Croissance => 'En croissance',
            self::Stable => 'Stable',
            self::Recul => 'En recul',
        };
    }
}
