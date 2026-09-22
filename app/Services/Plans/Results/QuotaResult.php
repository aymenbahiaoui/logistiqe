<?php

namespace App\Services\Plans\Results;

/**
 * One quantitative-limit check (produits / imports ce mois-ci / appels IA ce
 * mois-ci — see App\Services\Plans\QuotaTracker). `$label` is a short French
 * phrase describing what was counted (e.g. "imports ce mois-ci"), reused
 * verbatim inside message().
 */
final readonly class QuotaResult
{
    private const SEUIL_APPROCHE_POURCENT = 90.0;

    public function __construct(
        public int $utilise,
        public ?int $limite,
        public string $label,
    ) {}

    public function illimite(): bool
    {
        return $this->limite === null;
    }

    public function limiteAtteinte(): bool
    {
        return ! $this->illimite() && $this->utilise >= $this->limite;
    }

    public function approcheLimite(): bool
    {
        if ($this->illimite() || $this->limiteAtteinte()) {
            return false;
        }

        return ($this->utilise / $this->limite) * 100.0 >= self::SEUIL_APPROCHE_POURCENT;
    }

    /**
     * Null when there's nothing worth telling the user (comfortably under
     * the limit, or unlimited).
     */
    public function message(): ?string
    {
        if ($this->limiteAtteinte()) {
            return sprintf(
                'Limite atteinte : %d/%d %s. Passez à un plan supérieur pour continuer.',
                $this->utilise,
                $this->limite,
                $this->label,
            );
        }

        if ($this->approcheLimite()) {
            return sprintf('Vous approchez de la limite : %d/%d %s.', $this->utilise, $this->limite, $this->label);
        }

        return null;
    }
}
