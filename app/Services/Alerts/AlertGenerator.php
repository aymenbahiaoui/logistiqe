<?php

namespace App\Services\Alerts;

use App\Models\Company;

/**
 * One implementation per agent (Agent Prévision, Agent Stock, …). An
 * AlertGenerator's only job is to look at the current situation and describe
 * it as a list of AlertCandidate DTOs — it never touches the `alerts` table
 * itself; App\Services\Alerts\AlertEngine owns all dedup/history/resolution
 * logic uniformly across every agent.
 */
interface AlertGenerator
{
    /**
     * Matches `alerts.agent_emetteur` for every alert this generator
     * produces (e.g. 'agent_prevision', 'agent_stock').
     */
    public function nomAgent(): string;

    /**
     * @param  array<int, int>|null  $perimetre  Optional list of relevant
     *     entity ids (e.g. product ids) restricting the scope of this run.
     *     Null means the generator ran over its full natural scope (e.g. a
     *     nightly full-company run) — see AlertEngine::executer() for how
     *     this affects automatic resolution of disappeared situations.
     * @return AlertCandidate[]
     */
    public function genererAlertes(Company $company, ?array $perimetre = null): array;
}
