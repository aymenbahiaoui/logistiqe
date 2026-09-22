<?php

namespace App\Services\Commercial\Results;

/**
 * Output of App\Services\Commercial\CustomerChurnDetector::detecter().
 */
final readonly class CustomerChurnResult
{
    /**
     * @param  list<ClientEnRupture>  $clients
     */
    public function __construct(
        public array $clients,
        public float $volumeTotalPerduEstimeDh,
    ) {}

    public function estVide(): bool
    {
        return $this->clients === [];
    }
}
