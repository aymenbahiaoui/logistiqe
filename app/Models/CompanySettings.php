<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * Company-level configurable thresholds for Agent Stock's classification
 * engine (App\Services\Inventory\StockClassifier). One row per company
 * (unique company_id) — an explicit, dedicated table per this feature's
 * spec, distinct from companies.parametres (a different feature's JSON
 * settings blob).
 */
class CompanySettings extends Model
{
    use BelongsToCompany;

    protected $table = 'company_settings';

    public const DEFAUT_SEUIL_STOCK_FAIBLE_JOURS = 14;

    public const DEFAUT_SEUIL_SURSTOCK_JOURS = 120;

    public const DEFAUT_SEUIL_DLC_JOURS = 30;

    public const DEFAUT_ROTATION_FAIBLE_CLASSE_ABC = 'C';

    // DLC escalation-ratio thresholds — see
    // 2026_09_19_170000_add_dlc_thresholds_to_company_settings_table.php for
    // the full rationale behind these defaults and
    // App\Services\Dlc\DlcRiskAnalyzer for how `ratio` is computed and used.
    public const DEFAUT_SEUIL_DLC_RATIO_PROMOTION = 1.5;

    public const DEFAUT_SEUIL_DLC_RATIO_DESTOCKAGE = 1.0;

    public const DEFAUT_SEUIL_DLC_RATIO_LIQUIDATION = 0.5;

    // Agent Approvisionnement — see
    // App\Services\Alerts\Generators\SupplierAlertGenerator: number of a
    // supplier's most recent completed orders that must ALL be late for a
    // "retards récurrents" alert to fire. Default 3, matching the mission's
    // example phrasing exactly ("...sur les trois dernières commandes.").
    public const DEFAUT_SEUIL_RETARDS_RECURRENTS_FOURNISSEUR = 3;

    // Agent Prévision — see App\Services\Alerts\Generators\
    // ForecastGapAlertGenerator: percentage gap between a snapshot's
    // quantite_prevue and its evaluated quantite_reelle at or above which the
    // situation is surfaced as an alert. Default 20%: vigilance at this
    // threshold, action_requise at double it (see the generator).
    public const DEFAUT_SEUIL_ECART_PREVISION_POURCENTAGE = 20;

    // Agent Prévision — App\Services\Forecasting\UnderperformanceDetector.
    // Migrated from companies.parametres (see
    // 2026_09_21_100001_add_seuils_commerciaux_to_company_settings_table.php's
    // docblock for why): percentage drop vs. the trailing baseline window
    // above which a decline counts as "significant" (default 15%), and the
    // minimum number of consecutive recent weeks it must persist to count as
    // "durable" (default 6).
    public const DEFAUT_SEUIL_BAISSE_SIGNIFICATIVE_POURCENTAGE = 15.0;

    public const DEFAUT_SEUIL_BAISSE_DUREE_SEMAINES = 6;

    // App\Services\Commercial\SousPerformanceAnalyzer: percentage below the
    // pro-rata'd objectif at or under which a scope counts as "en retard sur
    // objectif". Default 20%, same round tolerance band already used for
    // seuil_ecart_prevision_pourcentage above.
    public const DEFAUT_SEUIL_RETARD_OBJECTIF_POURCENTAGE = 20;

    // App\Services\Commercial\CommercialActionRecommender — see
    // 2026_09_21_100001_..._table.php's docblock for the full defaults
    // rationale.
    public const DEFAUT_MARGE_MINIMALE_POURCENTAGE = 15.0;

    public const DEFAUT_REMISE_MAXIMALE_POURCENTAGE = 15.0;

    public const DEFAUT_BUDGET_PROMOTIONNEL_MENSUEL_DH = 5000.0;

    // Phase 2 §5 — App\Services\Commercial\AbsorptionAnalyzer : part de la
    // baisse d'un produit/gamme/marque qui doit se retrouver en croissance
    // chez des références similaires pour que la baisse soit annotée comme
    // "absorbée" (probable report de vente interne, pas une perte sèche).
    public const DEFAUT_SEUIL_ABSORPTION_POURCENTAGE = 50.0;

    // Phase 2 §5 — App\Services\Commercial\AutorisationPolicy : taux de
    // remise à partir duquel valider la recommandation exige au moins un
    // Manager, puis au moins un Owner. Manager reste sous le plafond
    // remise_maximale_pourcentage par défaut (15%) pour qu'une partie des
    // remises proposées reste soumise à validation dans la configuration de
    // base ; Owner (20%) est délibérément au-dessus de ce plafond par
    // défaut — il ne se déclenche que si une société relève elle-même son
    // propre plafond de remise.
    public const DEFAUT_SEUIL_REMISE_AUTORISATION_MANAGER_POURCENTAGE = 10.0;

    public const DEFAUT_SEUIL_REMISE_AUTORISATION_OWNER_POURCENTAGE = 20.0;

    // App\Services\Geographie\ZoneAnalyzer (Prompt 21 — business plan §11).
    // 15%: same round band already used for seuil_baisse_significative_pourcentage
    // above, applied symmetrically (>= +15% => croissance, <= -15% => recul).
    public const DEFAUT_SEUIL_CROISSANCE_ZONE_POURCENTAGE = 15;

    // Part du CA total au-delà de laquelle une zone est signalée comme un
    // risque de dépendance — 40% est la valeur par défaut explicitement
    // demandée par le prompt.
    public const DEFAUT_SEUIL_CONCENTRATION_ZONE_POURCENTAGE = 40;

    // Une zone est "sous-exploitée" quand son nombre de clients actifs OU
    // son panier moyen tombe sous cette fraction de la moyenne société —
    // 50% ("moitié de la normale") pour les deux signaux, voir ZoneAnalyzer.
    public const DEFAUT_SEUIL_SOUS_EXPLOITATION_ZONE_POURCENTAGE = 50;

    // App\Services\Roi (business plan §15). Délai après signalement par
    // CustomerChurnDetector pendant lequel un nouvel achat du client compte
    // comme un "retour" attribuable à la plateforme — 60 jours par défaut.
    public const DEFAUT_SEUIL_JOURS_RETOUR_CLIENT_RECUPERE = 60;

    // Taux de coût de possession annuel appliqué à la baisse de valeur du
    // stock en surstock pour estimer l'économie de trésorerie — 15%/an,
    // valeur courante en gestion de stock pour une TPE/PME, proratisée au
    // mois par EconomieStockCalculator.
    public const DEFAUT_TAUX_COUT_POSSESSION_STOCK_POURCENTAGE = 15.0;

    // App\Services\Roi\Support\CommandeUrgenteClassifier : une commande est
    // "urgente" quand le délai demandé au fournisseur (date_promise -
    // date_commande) est strictement inférieur à ce nombre de jours — 5 par
    // défaut, sous la plupart des délais fournisseur annoncés usuels.
    public const DEFAUT_SEUIL_COMMANDE_URGENTE_JOURS = 5;

    // majoration_commande_urgente_dh et cout_par_livraison_dh n'ont
    // délibérément AUCUNE valeur par défaut (voir la migration) : tant que
    // le client ne les a pas renseignés, les indicateurs qui en dépendent
    // affichent "non disponible", jamais une estimation inventée.

    // Phase 2 §1 — App\Services\Alerts\Generators\SupplierAlertGenerator :
    // écart entre le prix commandé et le prix reçu sur une ligne au-delà
    // duquel une alerte Vigilance est levée sur le fournisseur.
    public const DEFAUT_SEUIL_ECART_PRIX_FOURNISSEUR_POURCENTAGE = 10;

    // Phase 2 §6 — App\Services\Alerts\AlertEngine : une entité ne pèse pas
    // assez pour justifier une alerte si elle représente moins de ce % du CA
    // (sur les signaux qui exposent un montant en jeu) ET moins de ce nombre
    // de clients (sur les signaux qui exposent un nombre de clients) — voir
    // AlertEngine::estMateriel() pour la règle exacte (un seul signal
    // disponible suffit à rendre l'alerte matérielle).
    public const DEFAUT_SEUIL_MATERIALITE_ALERTE_DH_POURCENTAGE = 2.0;

    public const DEFAUT_SEUIL_MATERIALITE_ALERTE_CLIENTS = 5;

    // Nombre maximal de NOUVELLES alertes affichées comme "nouvelles" par
    // jour — le reste reste consultable dans le journal, juste sans
    // l'étiquette "nouveau" (voir App\Services\Alerts\AlertNouveauteRanker).
    public const DEFAUT_PLAFOND_NOUVELLES_ALERTES_JOUR = 10;

    // Nombre d'alertes du même type détectées le même jour à partir duquel
    // App\Http\Controllers\AlertController les regroupe en une seule entrée
    // dépliable dans le journal.
    public const DEFAUT_SEUIL_REGROUPEMENT_ALERTES = 4;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'seuil_stock_faible_jours_couverture',
        'seuil_surstock_jours_couverture',
        'seuil_dlc_jours_avant_peremption',
        'rotation_faible_classe_abc',
        'seuil_dlc_ratio_promotion',
        'seuil_dlc_ratio_destockage',
        'seuil_dlc_ratio_liquidation',
        'seuil_retards_recurrents_fournisseur',
        'seuil_ecart_prevision_pourcentage',
        'seuil_baisse_significative_pourcentage',
        'seuil_baisse_duree_semaines',
        'seuil_retard_objectif_pourcentage',
        'marge_minimale_pourcentage',
        'remise_maximale_pourcentage',
        'budget_promotionnel_mensuel_dh',
        'seuil_absorption_pourcentage',
        'seuil_remise_autorisation_manager_pourcentage',
        'seuil_remise_autorisation_owner_pourcentage',
        'seuil_croissance_zone_pourcentage',
        'seuil_concentration_zone_pourcentage',
        'seuil_sous_exploitation_zone_pourcentage',
        'seuil_jours_retour_client_recupere',
        'taux_cout_possession_stock_pourcentage',
        'seuil_commande_urgente_jours',
        'majoration_commande_urgente_dh',
        'cout_par_livraison_dh',
        'seuil_ecart_prix_fournisseur_pourcentage',
        'seuil_materialite_alerte_dh_pourcentage',
        'seuil_materialite_alerte_clients',
        'plafond_nouvelles_alertes_jour',
        'seuil_regroupement_alertes',
    ];

    protected function casts(): array
    {
        return [
            'seuil_stock_faible_jours_couverture' => 'integer',
            'seuil_surstock_jours_couverture' => 'integer',
            'seuil_dlc_jours_avant_peremption' => 'integer',
            'seuil_dlc_ratio_promotion' => 'float',
            'seuil_dlc_ratio_destockage' => 'float',
            'seuil_dlc_ratio_liquidation' => 'float',
            'seuil_retards_recurrents_fournisseur' => 'integer',
            'seuil_ecart_prevision_pourcentage' => 'integer',
            'seuil_baisse_significative_pourcentage' => 'float',
            'seuil_baisse_duree_semaines' => 'integer',
            'seuil_retard_objectif_pourcentage' => 'integer',
            'marge_minimale_pourcentage' => 'float',
            'remise_maximale_pourcentage' => 'float',
            'budget_promotionnel_mensuel_dh' => 'float',
            'seuil_absorption_pourcentage' => 'float',
            'seuil_remise_autorisation_manager_pourcentage' => 'float',
            'seuil_remise_autorisation_owner_pourcentage' => 'float',
            'seuil_croissance_zone_pourcentage' => 'integer',
            'seuil_concentration_zone_pourcentage' => 'integer',
            'seuil_sous_exploitation_zone_pourcentage' => 'integer',
            'seuil_jours_retour_client_recupere' => 'integer',
            'taux_cout_possession_stock_pourcentage' => 'float',
            'seuil_commande_urgente_jours' => 'integer',
            'majoration_commande_urgente_dh' => 'float',
            'cout_par_livraison_dh' => 'float',
            'seuil_ecart_prix_fournisseur_pourcentage' => 'integer',
            'seuil_materialite_alerte_dh_pourcentage' => 'float',
            'seuil_materialite_alerte_clients' => 'integer',
            'plafond_nouvelles_alertes_jour' => 'integer',
            'seuil_regroupement_alertes' => 'integer',
        ];
    }

    /**
     * Returns the existing settings row for a company, or a new, UNSAVED
     * instance pre-filled with the documented TPE/PME defaults above — so
     * callers never need to null-check a missing settings row.
     */
    public static function forCompany(int $companyId): self
    {
        return static::where('company_id', $companyId)->first() ?? new self([
            'company_id' => $companyId,
            'seuil_stock_faible_jours_couverture' => self::DEFAUT_SEUIL_STOCK_FAIBLE_JOURS,
            'seuil_surstock_jours_couverture' => self::DEFAUT_SEUIL_SURSTOCK_JOURS,
            'seuil_dlc_jours_avant_peremption' => self::DEFAUT_SEUIL_DLC_JOURS,
            'rotation_faible_classe_abc' => self::DEFAUT_ROTATION_FAIBLE_CLASSE_ABC,
            'seuil_dlc_ratio_promotion' => self::DEFAUT_SEUIL_DLC_RATIO_PROMOTION,
            'seuil_dlc_ratio_destockage' => self::DEFAUT_SEUIL_DLC_RATIO_DESTOCKAGE,
            'seuil_dlc_ratio_liquidation' => self::DEFAUT_SEUIL_DLC_RATIO_LIQUIDATION,
            'seuil_retards_recurrents_fournisseur' => self::DEFAUT_SEUIL_RETARDS_RECURRENTS_FOURNISSEUR,
            'seuil_ecart_prevision_pourcentage' => self::DEFAUT_SEUIL_ECART_PREVISION_POURCENTAGE,
            'seuil_baisse_significative_pourcentage' => self::DEFAUT_SEUIL_BAISSE_SIGNIFICATIVE_POURCENTAGE,
            'seuil_baisse_duree_semaines' => self::DEFAUT_SEUIL_BAISSE_DUREE_SEMAINES,
            'seuil_retard_objectif_pourcentage' => self::DEFAUT_SEUIL_RETARD_OBJECTIF_POURCENTAGE,
            'marge_minimale_pourcentage' => self::DEFAUT_MARGE_MINIMALE_POURCENTAGE,
            'remise_maximale_pourcentage' => self::DEFAUT_REMISE_MAXIMALE_POURCENTAGE,
            'budget_promotionnel_mensuel_dh' => self::DEFAUT_BUDGET_PROMOTIONNEL_MENSUEL_DH,
            'seuil_absorption_pourcentage' => self::DEFAUT_SEUIL_ABSORPTION_POURCENTAGE,
            'seuil_remise_autorisation_manager_pourcentage' => self::DEFAUT_SEUIL_REMISE_AUTORISATION_MANAGER_POURCENTAGE,
            'seuil_remise_autorisation_owner_pourcentage' => self::DEFAUT_SEUIL_REMISE_AUTORISATION_OWNER_POURCENTAGE,
            'seuil_croissance_zone_pourcentage' => self::DEFAUT_SEUIL_CROISSANCE_ZONE_POURCENTAGE,
            'seuil_concentration_zone_pourcentage' => self::DEFAUT_SEUIL_CONCENTRATION_ZONE_POURCENTAGE,
            'seuil_sous_exploitation_zone_pourcentage' => self::DEFAUT_SEUIL_SOUS_EXPLOITATION_ZONE_POURCENTAGE,
            'seuil_jours_retour_client_recupere' => self::DEFAUT_SEUIL_JOURS_RETOUR_CLIENT_RECUPERE,
            'taux_cout_possession_stock_pourcentage' => self::DEFAUT_TAUX_COUT_POSSESSION_STOCK_POURCENTAGE,
            'seuil_commande_urgente_jours' => self::DEFAUT_SEUIL_COMMANDE_URGENTE_JOURS,
            'majoration_commande_urgente_dh' => null,
            'cout_par_livraison_dh' => null,
            'seuil_ecart_prix_fournisseur_pourcentage' => self::DEFAUT_SEUIL_ECART_PRIX_FOURNISSEUR_POURCENTAGE,
            'seuil_materialite_alerte_dh_pourcentage' => self::DEFAUT_SEUIL_MATERIALITE_ALERTE_DH_POURCENTAGE,
            'seuil_materialite_alerte_clients' => self::DEFAUT_SEUIL_MATERIALITE_ALERTE_CLIENTS,
            'plafond_nouvelles_alertes_jour' => self::DEFAUT_PLAFOND_NOUVELLES_ALERTES_JOUR,
            'seuil_regroupement_alertes' => self::DEFAUT_SEUIL_REGROUPEMENT_ALERTES,
        ]);
    }
}
