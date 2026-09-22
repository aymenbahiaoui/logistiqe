<?php

namespace App\Enums;

enum Plan: string
{
    case Essential = 'essential';
    case Business = 'business';
    case Advanced = 'advanced';

    public function label(): string
    {
        return match ($this) {
            self::Essential => 'Essential',
            self::Business => 'Business',
            self::Advanced => 'Advanced',
        };
    }

    /**
     * Modules included at this tier — Prompt 16's three-level model:
     * Essential (stocks, ventes, alertes, prévision simple, fournisseurs,
     * tableau de bord — none of these are gated Feature cases, they're
     * simply always available) / Business (+ the modules listed below) /
     * Advanced (+ everything, including the not-yet-built
     * intégrations/automatisations/agents avancés).
     *
     * @return list<Feature>
     */
    public function fonctionnalites(): array
    {
        return match ($this) {
            self::Essential => [],
            self::Business => [
                Feature::Dlc,
                Feature::Achats,
                Feature::Entrepot,
                Feature::Transport,
                Feature::PrevisionsAvancees,
                Feature::RecommandationsIa,
            ],
            self::Advanced => Feature::cases(),
        };
    }

    public function inclut(Feature $feature): bool
    {
        return in_array($feature, $this->fonctionnalites(), true);
    }

    /**
     * Maximum number of active products this plan allows. `null` = illimité.
     */
    public function limiteProduits(): ?int
    {
        return match ($this) {
            self::Essential => 200,
            self::Business => 2000,
            self::Advanced => null,
        };
    }

    /**
     * Maximum number of imports (App\Models\DataImport rows) per calendar
     * month. `null` = illimité.
     */
    public function limiteImportsParMois(): ?int
    {
        return match ($this) {
            self::Essential => 5,
            self::Business => 30,
            self::Advanced => null,
        };
    }

    /**
     * Maximum number of successful LLM narrative calls
     * (App\Models\NarrativeUsageLog, `succes = true`) per calendar month.
     * `null` = illimité. Essential is 0 regardless of this value —
     * App\Enums\Feature::RecommandationsIa isn't in its `fonctionnalites()`
     * at all, so App\Services\Narrative\NarrativeService never even reaches
     * this quota check for an Essential-tier company.
     */
    public function limiteAppelsIaParMois(): ?int
    {
        return match ($this) {
            self::Essential => 0,
            self::Business => 500,
            self::Advanced => null,
        };
    }

    /**
     * Prix mensuel de ce plan en DH — voir config/plans.php (business plan
     * §15, App\Services\Roi\RoiSummaryService).
     */
    public function prixMensuelDh(): float
    {
        return (float) config("plans.prix_mensuel_dh.{$this->value}");
    }
}
