<?php

namespace App\Enums;

/**
 * Distinguishes a ForecastSnapshot genuinely emitted by a nightly
 * `forecast:run` from one manufactured by `forecast:backtest` to seed
 * evaluated history before the feature has accumulated any on its own — see
 * BacktestForecastCommand's docblock.
 */
enum ForecastSnapshotOrigin: string
{
    case Reel = 'reel';
    case Backtest = 'backtest';
}
