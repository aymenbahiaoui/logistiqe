<?php

namespace App\Services\Narrative;

/**
 * Builds the strict system/user prompt pair enforcing Prompt 15's
 * non-negotiable contract: the LLM only rephrases the facts it is handed —
 * every number, threshold, classification and recommendation must already
 * come from the PHP calculation engine (see the caller's `$faits` array,
 * e.g. App\Services\Executive\ExecutiveSummaryService). It never invents a
 * figure, recomputes anything, or decides an action.
 */
final class PromptBuilder
{
    public function systeme(): string
    {
        return <<<'TEXTE'
        Tu reformules, en français, des faits déjà calculés par un moteur métier logistique. Tu ne fais QUE reformuler, prioriser et expliquer — tu n'inventes, ne recalcules et ne modifies JAMAIS un chiffre, un seuil, une classification ou une recommandation. Utilise uniquement les faits fournis, tels quels.

        Règles strictes :
        - N'utilise aucune information en dehors des faits fournis.
        - Ne décide d'aucune action nouvelle : si les faits contiennent déjà une action recommandée, reformule-la, ne la remplace pas.
        - Ton professionnel, concret, destiné à un dirigeant de TPE marocaine. Zéro jargon anglais, zéro tournure marketing.
        - 1 à 5 phrases courtes maximum.
        - Réponds uniquement par le texte final en français, sans préambule, sans guillemets, sans markdown.
        TEXTE;
    }

    /**
     * @param  array<string, mixed>  $faits  Plain, already-computed facts —
     *         never free text produced by a previous LLM call.
     */
    public function utilisateur(string $agent, array $faits): string
    {
        return sprintf(
            "Agent source : %s\nFaits à reformuler (JSON, ne pas modifier les valeurs) :\n%s",
            $agent,
            json_encode($faits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        );
    }
}
