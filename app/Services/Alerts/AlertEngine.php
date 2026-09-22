<?php

namespace App\Services\Alerts;

use App\Enums\AlertLevel;
use App\Enums\AlertStatus;
use App\Models\Alert;
use App\Models\AlertHistoryEntry;
use App\Models\Company;
use App\Models\CompanySettings;
use App\Models\Sale;
use App\Services\Logistics\Confidence;
use Carbon\CarbonImmutable;

/**
 * Single entry point for turning an AlertGenerator's output into `alerts` /
 * `alert_history` rows. Every agent (Agent Prévision, Agent Stock, …) goes
 * through this class instead of writing to `alerts` itself — see
 * App\Services\Alerts\AlertGenerator.
 *
 * ## Matching ("the same" alert across runs)
 *
 * (company_id, agent_emetteur, type, alertable_type, alertable_id),
 * REGARDLESS of the matched alert's current `statut`. Matching only
 * `ouverte` rows would make a resolved alert's recurrence always create a
 * brand-new row instead of reopening the original — see "Réouverture" below.
 *
 * ## Réouverture — deliberate choices
 *
 * - A `traitee` (closed, whether by auto-resolution or by the user marking
 *   it done) alert whose situation recurs is REOPENED in place:
 *   `premiere_detection_le` is left UNCHANGED (it keeps the original
 *   first-ever-seen timestamp — a recurring, long-running situation should
 *   not look "new" every time it comes back), `derniere_detection_le` is
 *   bumped to now, content fields refreshed, and a `reouverte` history entry
 *   is logged.
 * - A `ignoree` alert is treated differently: the user made an explicit
 *   decision to dismiss it, and mere recurrence of the exact same situation
 *   should respect that decision rather than pester them again — so it
 *   STAYS ignored. The one exception: if the new candidate's `niveau` is
 *   strictly WORSE than the ignored alert's stored `niveau`, this is a
 *   genuine escalation the user never had a chance to weigh in on, so it IS
 *   reopened (history entry notes `_reouverture: escalade_depuis_ignoree`).
 *
 * ## Résolution automatique + perimetre
 *
 * After processing every candidate from this run, any `ouverte` alert for
 * this (company, agent) whose (type, alertable_type, alertable_id) did NOT
 * appear among the candidates is closed (`statut = traitee`,
 * `resolue_automatiquement`). When `$perimetre` was given, this scan is
 * restricted to alerts whose `alertable_id` is in that list — a
 * perimeter-restricted run (e.g. Agent Stock recomputing a single product
 * after one stock movement) must NEVER auto-resolve some other,
 * un-recomputed product's still-valid alert just because this run didn't
 * mention it.
 *
 * ## Matérialité (Phase 2 §6) — the anti-noise gate
 *
 * Every candidate is filtered through `estMateriel()` BEFORE the per-
 * candidate loop below, so a candidate that fails the gate never reaches
 * `creer()`/`mettreAJour()` AND never enters `$clesTraitees` — meaning if it
 * used to be material and no longer is, its existing alert is auto-resolved
 * by `resoudreDisparues()` exactly like a genuinely-disappeared situation,
 * which is the correct behaviour (a situation that stopped being material
 * IS a situation that's over, from this feature's point of view). See
 * `estMateriel()` for the exact rule — deliberately an "any available
 * signal clears the bar" rule, not "every signal must clear it": a
 * dependency risk on very few clients must never be suppressed just because
 * its client count is low, since a low client count is often exactly what
 * makes it a genuine risk, not a symptom of it being noise.
 */
final class AlertEngine
{
    private const NIVEAU_RANG = [
        'normal' => 0,
        'vigilance' => 1,
        'action_requise' => 2,
    ];

    /** Trailing window used to compute "% of company CA" for the materiality gate. */
    private const FENETRE_CA_JOURS = 90;

    /**
     * @param  array<int, int>|null  $perimetre
     */
    public function executer(Company $company, AlertGenerator $generator, ?array $perimetre = null): void
    {
        $maintenant = CarbonImmutable::now();
        $candidats = $this->filtrerParMaterialite($company, $generator->genererAlertes($company, $perimetre));

        $clesTraitees = [];

        foreach ($candidats as $candidat) {
            $clesTraitees[$this->cle($candidat->type, $candidat->alertableType, $candidat->alertableId, $candidat->titre)] = true;

            $existante = $this->trouverAlerteExistante($company, $generator->nomAgent(), $candidat);

            if ($existante === null) {
                $this->creer($company, $generator->nomAgent(), $candidat, $maintenant);

                continue;
            }

            match ($existante->statut) {
                AlertStatus::Ouverte => $this->mettreAJour($existante, $candidat, $maintenant),
                AlertStatus::Traitee => $this->reouvrir($existante, $candidat, $maintenant, false),
                AlertStatus::Ignoree => $this->traiterCandidatSurAlerteIgnoree($existante, $candidat, $maintenant),
            };
        }

        $this->resoudreDisparues($company, $generator->nomAgent(), $clesTraitees, $perimetre);
    }

    /**
     * Writes one `alert_history` row. The single method every state
     * transition (automatic, in this class, or user-triggered, from
     * App\Http\Controllers\AlertController) goes through, so history
     * logging can never be skipped by a code path forgetting to call it.
     *
     * @param  array<string, mixed>|null  $donnees
     */
    public function consignerEvenement(Alert $alert, string $evenement, ?array $donnees = null, ?int $auteurId = null): void
    {
        AlertHistoryEntry::create([
            'alert_id' => $alert->id,
            'evenement' => $evenement,
            'donnees' => $donnees,
            'survenu_le' => CarbonImmutable::now(),
            'auteur_id' => $auteurId,
        ]);
    }

    /**
     * @param  list<AlertCandidate>  $candidats
     * @return list<AlertCandidate>
     */
    private function filtrerParMaterialite(Company $company, array $candidats): array
    {
        if ($candidats === []) {
            return [];
        }

        $settings = CompanySettings::forCompany($company->id);
        $seuilCaPourcentage = (float) $settings->seuil_materialite_alerte_dh_pourcentage;
        $seuilClients = (int) $settings->seuil_materialite_alerte_clients;

        $besoinCa = false;
        foreach ($candidats as $candidat) {
            if ($candidat->montantEnJeuDh !== null) {
                $besoinCa = true;
                break;
            }
        }

        $caTotal = $besoinCa
            ? (float) Sale::where('company_id', $company->id)
                ->where('date_vente', '>=', CarbonImmutable::now()->subDays(self::FENETRE_CA_JOURS)->toDateString())
                ->sum('montant')
            : 0.0;

        return array_values(array_filter(
            $candidats,
            fn (AlertCandidate $c): bool => $this->estMateriel($c, $seuilCaPourcentage, $seuilClients, $caTotal),
        ));
    }

    /**
     * Deux règles indépendantes, dans cet ordre :
     *
     * 1. Confiance : une alerte dont le calcul sous-jacent est explicitement
     *    Confidence::Faible est toujours écartée, quels que soient les
     *    autres signaux. Seuls les générateurs à l'échelle d'un AGRÉGAT
     *    (une zone géographique, une gamme entière — GeographieAlertGenerator,
     *    SalesUnderperformanceAlertGenerator) peuplent ce champ : pour ces
     *    deux-là, une confiance faible provient typiquement du même manque
     *    de données (peu de clients, peu d'historique) qui rend aussi
     *    l'entité peu matérielle — les deux signaux sont corrélés, un veto
     *    n'exclut donc pas les cas "gros enjeu mais incertain". Les
     *    générateurs par PRODUIT (Stock/DLC/Prévision) ne peuplent jamais ce
     *    champ : leur confiance dépend souvent de facteurs sans rapport
     *    avec la gravité du produit lui-même (ex. historique fournisseur
     *    encore mince pour une société toute neuve) — un veto y aurait
     *    supprimé des ruptures de stock bien réelles, voir l'historique de
     *    ce fichier.
     * 2. Matérialité (CA/clients) : survit dès qu'AU MOINS UN signal
     *    disponible est positif — voir le docblock de classe. Une
     *    dépendance à très peu de clients ne doit jamais être supprimée
     *    simplement parce que son nombre de clients est faible, si son
     *    poids en CA est réel.
     *
     * Un candidat sans aucun signal de matérialité disponible (la plupart
     * des types d'alerte n'en ont aucun — voir AlertCandidate) n'est jamais
     * filtré sur cet axe : on ne peut pas être plus strict que ce qui est
     * mesurable.
     */
    private function estMateriel(AlertCandidate $candidat, float $seuilCaPourcentage, int $seuilClients, float $caTotal): bool
    {
        if ($candidat->confiance === Confidence::Faible) {
            return false;
        }

        $signaux = [];

        // caTotal <= 0.0 (aucune vente sur la fenêtre — société toute
        // neuve, ou historique pas encore importé) : on ne PEUT PAS juger
        // le % de CA, ce n'est pas la même chose que juger qu'il est trop
        // faible. Le signal est alors simplement omis, jamais compté contre
        // le candidat — sans quoi une société sans historique de ventes
        // verrait toutes ses alertes chiffrées supprimées par construction.
        if ($candidat->montantEnJeuDh !== null && $caTotal > 0.0) {
            $signaux[] = (($candidat->montantEnJeuDh / $caTotal) * 100.0) >= $seuilCaPourcentage;
        }

        if ($candidat->nombreClientsConcernes !== null) {
            $signaux[] = $candidat->nombreClientsConcernes >= $seuilClients;
        }

        if ($signaux === []) {
            return true;
        }

        return in_array(true, $signaux, true);
    }

    /**
     * Matching key for "the same" alert across runs. When there IS a single
     * model instance (alertable_type/id set), that morph pair is an
     * unambiguous key on its own. For a gamme/marque-level situation
     * (alertable stays null — no single model instance to point at, and the
     * fixed `alerts` schema carries no dedicated "gamme/marque code"
     * column), $titre is folded into the key instead: it embeds the
     * gamme/marque name (e.g. "Sous-performance — gamme Alimentaire") and is
     * stable across runs for the same target — the same pragmatic choice
     * the previous App\Services\Forecasting\AlertDispatcher made. Without
     * this, every null-alertable situation of the same $type would
     * collapse onto a single row regardless of which gamme/marque it's
     * actually about.
     */
    private function cle(string $type, ?string $alertableType, ?int $alertableId, ?string $titre = null): string
    {
        if ($alertableType === null && $alertableId === null) {
            return $type.'|titre:'.$titre;
        }

        return $type.'|'.$alertableType.'|'.$alertableId;
    }

    private function trouverAlerteExistante(Company $company, string $agent, AlertCandidate $candidat): ?Alert
    {
        $query = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', $agent)
            ->where('type', $candidat->type);

        if ($candidat->alertableType === null && $candidat->alertableId === null) {
            $query->whereNull('alertable_type')->whereNull('alertable_id')->where('titre', $candidat->titre);
        } else {
            $query->where('alertable_type', $candidat->alertableType)->where('alertable_id', $candidat->alertableId);
        }

        return $query->orderByDesc('id')->first();
    }

    private function creer(Company $company, string $agent, AlertCandidate $candidat, CarbonImmutable $maintenant): void
    {
        $alert = Alert::create([
            'company_id' => $company->id,
            'type' => $candidat->type,
            'agent_emetteur' => $agent,
            'niveau' => $candidat->niveau,
            'alertable_type' => $candidat->alertableType,
            'alertable_id' => $candidat->alertableId,
            'titre' => $candidat->titre,
            'explication' => $candidat->explication,
            'action_recommandee' => $candidat->actionRecommandee,
            'echeance' => $candidat->echeance,
            'statut' => AlertStatus::Ouverte,
            'premiere_detection_le' => $maintenant,
            'derniere_detection_le' => $maintenant,
            'derniere_donnees' => $candidat->donnees,
            'montant_en_jeu_dh' => $candidat->montantEnJeuDh,
            'nombre_clients_concernes' => $candidat->nombreClientsConcernes,
        ]);

        $this->consignerEvenement($alert, 'creee', $candidat->donnees);
    }

    private function mettreAJour(Alert $alert, AlertCandidate $candidat, CarbonImmutable $maintenant): void
    {
        $escalade = $this->estEscalade($alert->niveau, $candidat->niveau);
        $changement = $this->donneesOntChange($alert->derniere_donnees, $candidat->donnees);

        $alert->fill([
            'niveau' => $candidat->niveau,
            'titre' => $candidat->titre,
            'explication' => $candidat->explication,
            'action_recommandee' => $candidat->actionRecommandee,
            'echeance' => $candidat->echeance,
            'derniere_detection_le' => $maintenant,
            'derniere_donnees' => $candidat->donnees,
            'montant_en_jeu_dh' => $candidat->montantEnJeuDh,
            'nombre_clients_concernes' => $candidat->nombreClientsConcernes,
        ]);
        $alert->save();

        // Only log when something actually moved (never spam identical
        // nightly no-op updates) — but ALWAYS log a genuine escalation, even
        // if the rest of the snapshot barely changed.
        if ($escalade || $changement) {
            $this->consignerEvenement($alert, 'mise_a_jour', $candidat->donnees);
        }
    }

    private function reouvrir(Alert $alert, AlertCandidate $candidat, CarbonImmutable $maintenant, bool $escaladeDepuisIgnoree): void
    {
        $alert->fill([
            'statut' => AlertStatus::Ouverte,
            'niveau' => $candidat->niveau,
            'titre' => $candidat->titre,
            'explication' => $candidat->explication,
            'action_recommandee' => $candidat->actionRecommandee,
            'echeance' => $candidat->echeance,
            // premiere_detection_le deliberately left untouched — see class
            // docblock ("Réouverture").
            'derniere_detection_le' => $maintenant,
            'derniere_donnees' => $candidat->donnees,
            'montant_en_jeu_dh' => $candidat->montantEnJeuDh,
            'nombre_clients_concernes' => $candidat->nombreClientsConcernes,
        ]);
        $alert->save();

        $donnees = $candidat->donnees ?? [];
        if ($escaladeDepuisIgnoree) {
            $donnees['_reouverture'] = 'escalade_depuis_ignoree';
        }

        $this->consignerEvenement($alert, 'reouverte', $donnees);
    }

    private function traiterCandidatSurAlerteIgnoree(Alert $existante, AlertCandidate $candidat, CarbonImmutable $maintenant): void
    {
        if ($this->estEscalade($existante->niveau, $candidat->niveau)) {
            $this->reouvrir($existante, $candidat, $maintenant, true);
        }

        // Otherwise: left untouched — respects the user's explicit decision
        // to ignore this situation (see class docblock).
    }

    /**
     * @param  array<string, bool>  $clesTraitees
     * @param  array<int, int>|null  $perimetre
     */
    private function resoudreDisparues(Company $company, string $agent, array $clesTraitees, ?array $perimetre): void
    {
        $query = Alert::where('company_id', $company->id)
            ->where('agent_emetteur', $agent)
            ->where('statut', AlertStatus::Ouverte);

        if ($perimetre !== null) {
            $query->whereIn('alertable_id', $perimetre);
        }

        foreach ($query->get() as $alert) {
            $cle = $this->cle($alert->type, $alert->alertable_type, $alert->alertable_id, $alert->titre);

            if (isset($clesTraitees[$cle])) {
                continue;
            }

            $alert->statut = AlertStatus::Traitee;
            $alert->save();

            $this->consignerEvenement($alert, 'resolue_automatiquement');
        }
    }

    private function estEscalade(AlertLevel $ancien, AlertLevel $nouveau): bool
    {
        return self::NIVEAU_RANG[$nouveau->value] > self::NIVEAU_RANG[$ancien->value];
    }

    /**
     * @param  array<string, mixed>|null  $ancien
     * @param  array<string, mixed>|null  $nouveau
     */
    private function donneesOntChange(?array $ancien, ?array $nouveau): bool
    {
        return $this->normaliser($ancien) !== $this->normaliser($nouveau);
    }

    /**
     * @param  array<string, mixed>|null  $donnees
     */
    private function normaliser(?array $donnees): string
    {
        if ($donnees === null || $donnees === []) {
            return '';
        }

        $copie = $donnees;
        ksort($copie);

        return json_encode($copie);
    }
}
