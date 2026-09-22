<?php

namespace App\Enums;

/**
 * Every module App\Services\Plans\FeatureGate can gate behind a plan tier
 * (see Plan::inclut()) — Prompt 16. A case existing here does NOT imply its
 * screens exist yet: Integrations/Automatisations/AgentsAvances are listed
 * for the Advanced tier even though nothing in the app currently implements
 * them; FeatureGate simply has nothing to block for those yet.
 */
enum Feature: string
{
    case Dlc = 'dlc';
    case Achats = 'achats';
    case Entrepot = 'entrepot';
    case Transport = 'transport';
    case PrevisionsAvancees = 'previsions_avancees';
    case RecommandationsIa = 'recommandations_ia';
    case Integrations = 'integrations';
    case Automatisations = 'automatisations';
    case AgentsAvances = 'agents_avances';

    public function label(): string
    {
        return match ($this) {
            self::Dlc => 'Suivi DLC',
            self::Achats => 'Approvisionnement',
            self::Entrepot => 'Agent Entrepôt',
            self::Transport => 'Agent Transport',
            self::PrevisionsAvancees => 'Prévisions avancées',
            self::RecommandationsIa => 'Recommandations IA',
            self::Integrations => 'Intégrations',
            self::Automatisations => 'Automatisations',
            self::AgentsAvances => 'Agents avancés',
        };
    }
}
