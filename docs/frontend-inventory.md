# Inventaire du frontend — Intelligence Logistique

Audit exhaustif du frontend React existant (`resources/js/`), en vue de la reconstruction du backend Laravel autour de ce frontend via Inertia.js. Ce document ne décrit **que ce qui existe déjà dans le code** — aucune fonctionnalité n'est inventée.

> Portée : 73 fichiers lus (App.jsx, main.jsx, 5 pages, 23 composants "landing", 14 composants `dashboard/`, 15 composants `logistics-dashboard/`, 10 pages `logistics-dashboard/pages/`, 2 contextes, 2 fichiers de données).

---

## 0. Architecture générale (à lire avant tout)

Le frontend contient **deux systèmes de données/i18n parallèles et non connectés** :

1. **Système i18n (`resources/js/i18n/translations.js` + `LanguageContext.jsx`)** : dictionnaire `en`/`fr` complet, avec un toggle de langue fonctionnel (persisté dans `localStorage["il-lang"]`). Utilisé par : toute la Landing page, Login/Register (libellés), et la vue **Superviseur** du Dashboard (`SupervisorOverview`, `CompaniesPage`, `BillingPage`, `ActivityLogPage`, `SettingsPage` sous `components/dashboard/`). Les montants y sont en **dollars ($)**.
2. **Système de données statiques françaises (`resources/js/data/dashboardData.js`)** : un seul jeu de données, **en français uniquement**, non branché sur `LanguageContext`. Utilisé par `LogisticsDashboard.jsx` et tous les composants/pages sous `components/logistics-dashboard/` (la vue **Company Admin**, alias "Intelligence Logistique"). Les montants y sont en **euros (€)**.

Un **routage à deux niveaux** coexiste :
- Routage React Router (`App.jsx`) : `/`, `/login`, `/register`, `/dashboard`.
- Routage interne par état React (pas d'URL dédiée) :
  - `Dashboard.jsx` bascule entre rôle `"company"` et `"supervisor"` via `useState`.
  - `LogisticsDashboard.jsx` bascule entre 11 "onglets" (`activeNav`) via `useState`, sans URL ni deep-link.

Un **ensemble de composants orphelins** existe sous `components/dashboard/` : `CompanyOverview.jsx`, `InventoryPage.jsx`, `WarehousesPage.jsx`, `TransportationPage.jsx`, `SuppliersPage.jsx`, `AIAgentsPage.jsx`, `CompanySettingsPage.jsx`. Ils lisent `t.dashboard.*` (namespace i18n, en $) mais **ne sont importés nulle part** (vérifié par recherche globale) — probablement une v1 abandonnée du dashboard "Company" au profit de `LogisticsDashboard`/`dashboardData.js`. Voir section 4 et 7.

---

## 1. Pages

| # | Fichier | Route (React Router) / clé interne | Titre / heading affiché |
|---|---|---|---|
| 1 | `resources/js/pages/Landing.jsx` | `/` | Composite de 15 sections (voir 2.1); H1 principal dans `Hero.jsx` : *"{headingBefore}{headingHighlight}{headingAfter}"* → FR : "Système d'exploitation **Logistique** alimenté par l'IA" |
| 2 | `resources/js/pages/Login.jsx` | `/login` | *"Connectez-vous à votre compte"* (`t.auth.login.title`) |
| 3 | `resources/js/pages/Register.jsx` | `/register` | *"Créez votre compte"* (`t.auth.register.title`) |
| 4 | `resources/js/pages/Dashboard.jsx` (rôle `supervisor`) | `/dashboard` interne : `activeIndex` 0 | *"Aperçu de la plateforme"* (`t.dashboard.supervisor.welcome`) |
| 4a | idem, `activeIndex` 1 → `components/dashboard/CompaniesPage.jsx` | `/dashboard` interne | *"Entreprises"* (`companiesTitle`) |
| 4b | idem, `activeIndex` 2 → `components/dashboard/BillingPage.jsx` | `/dashboard` interne | *"Facturation"* (`billing.title`) |
| 4c | idem, `activeIndex` 3 → `components/dashboard/ActivityLogPage.jsx` | `/dashboard` interne | *"Journal d'activité"* (`activityLog.title`) |
| 4d | idem, `activeIndex` 4 → `components/dashboard/SettingsPage.jsx` | `/dashboard` interne | *"Paramètres de la plateforme"* (`settings.title`) |
| 5 | `resources/js/pages/LogisticsDashboard.jsx` (rôle `company`, défaut) | `/dashboard` interne : `activeNav="dashboard"` | *"Bonjour Ihab 👋"* (texte en dur dans `PageHeader`) |
| 5a | `activeNav="stock"` → `logistics-dashboard/pages/StockPage.jsx` | `/dashboard` interne | *"Stocks"* |
| 5b | `activeNav="warehouses"` → `logistics-dashboard/pages/WarehousesPage.jsx` | `/dashboard` interne | *"Entrepôts"* |
| 5c | `activeNav="purchasing"` → `logistics-dashboard/pages/PurchasingPage.jsx` | `/dashboard` interne | *"Achats"* |
| 5d | `activeNav="suppliers"` → `logistics-dashboard/pages/SuppliersPage.jsx` | `/dashboard` interne | *"Fournisseurs"* |
| 5e | `activeNav="transport"` → `logistics-dashboard/pages/TransportPage.jsx` | `/dashboard` interne | *"Transport"* |
| 5f | `activeNav="deliveries"` → `logistics-dashboard/pages/DeliveriesPage.jsx` | `/dashboard` interne | *"Livraisons"* |
| 5g | `activeNav="analytics"` → `logistics-dashboard/pages/AnalyticsPage.jsx` | `/dashboard` interne | *"Analyses"* |
| 5h | `activeNav="forecast"` → `logistics-dashboard/pages/ForecastPage.jsx` | `/dashboard` interne | *"Prévisions IA"* |
| 5i | `activeNav="reports"` → `logistics-dashboard/pages/ReportsPage.jsx` | `/dashboard` interne | *"Rapports"* |
| 5j | `activeNav="settings"` → `logistics-dashboard/pages/SettingsPage.jsx` | `/dashboard` interne | *"Paramètres"* |

Composants orphelins (non routés, non importés) : `components/dashboard/CompanyOverview.jsx`, `InventoryPage.jsx`, `WarehousesPage.jsx`, `TransportationPage.jsx`, `SuppliersPage.jsx`, `AIAgentsPage.jsx`, `CompanySettingsPage.jsx` — listés pour mémoire en section 4.

---

## 2. Inventaire de données par page

### 2.1 Landing (`pages/Landing.jsx`) — toutes les données via `useLanguage().t`, source `i18n/translations.js`

Toutes les sections sont des tableaux de chaînes/objets statiques dans `translations.js`, dupliqués en `en`/`fr`. Aucune donnée n'est dynamique (pas de fetch, pas de props).

| Section (composant) | Variable (`t.<clé>`) | Type | Exemple (FR) |
|---|---|---|---|
| `Navbar.jsx` | `nav.links` | `string[5]` | `["À propos","Plateforme","IA","Entreprise","Feuille de route"]` |
| `Navbar.jsx` | `nav.cta` | `string` | `"Devenir partenaire"` |
| `Navbar.jsx` | `nav_extra.login` | `string` | `"Connexion"` |
| `Hero.jsx` | `hero.headingBefore/Highlight/After` | `string` | `"Système d'exploitation "/"Logistique"/" alimenté par l'IA"` |
| `Hero.jsx` | `hero.tagline` | `string` | `"Transformer la logistique. Intelligemment."` |
| `Hero.jsx` | `hero.description` | `string` | texte long |
| `Hero.jsx` | `hero.ctaPrimary`/`ctaSecondary` | `string` | `"Devenir partenaire"` / `"Découvrir la plateforme"` |
| `Hero.jsx` | `hero.poweredByLabel`/`poweredByName` | `string` | `"Propulsé par"` / `"Intelligence Agency"` |
| `HeroGraphic.jsx` | `hero.chips.onTime`/`route` | `string` | `"98 % de livraisons à l'heure"` / `"Optimisation IA des itinéraires"` |
| `About.jsx` | `about.eyebrow/title/description` | `string` | — |
| `About.jsx` | `about.ecosystemLabel` | `string` | `"Notre écosystème"` |
| `About.jsx` | `about.ecosystem` | `string[4]` (icônes codées en dur dans le composant, index 2 = actif) | `["Intelligence Finance","Intelligence RH","Intelligence Logistique","Futures solutions IA..."]` |
| `Challenge.jsx` | `challenge.problems` | `string[6]` | `"Processus logistiques manuels et tableurs"` |
| `Challenge.jsx` | `challenge.results` | `string[4]` | `"Coûts plus élevés"` |
| `Vision.jsx` | `vision.nodes` | `string[7]` (positionnés en cercle via angle calculé) | `"Inventaire"`, ... |
| `Modules.jsx` | `modules.items` | `{title:string, items:string[6]}[4]` | `{title:"Gestion des stocks", items:[...]}` |
| `Transportation.jsx` | `transportation.features` | `string[8]` | `"Gestion de flotte"` |
| `Transportation.jsx` | `transportation.chips` | `string[3]` | `["Itinéraires","Carburant","Alertes"]` |
| `AIAgents.jsx` | `aiAgents.orchestrator` | `string` | `"ORCHESTRATEUR"` |
| `AIAgents.jsx` | `aiAgents.agents` | `string[8]` | `"Agent Inventaire"` |
| `Architecture.jsx` | `architecture.row1/row2/row3` | `string[3]/[3]/[2]` | `["Utilisateurs","Web / Bureau / Mobile","Passerelle API"]` |
| `AI.jsx` | `ai.left`/`ai.right` | `string[5]/[5]` | `"Prévoir la demande d'inventaire"` |
| `Benefits.jsx` | `benefits.items` | `string[8]` | `"Augmenter la productivité opérationnelle"` |
| `Customers.jsx` | `customers.items` | `string[10]` | `"Industrie manufacturière"` |
| `BusinessModel.jsx` | `businessModel.plans` | `{title,desc}[5]` | `{title:"Cloud SaaS", desc:"Abonnement mensuel"}` |
| `Roadmap.jsx` | `roadmap.phases` | `{phase,range,items:string[]}[4]` | `{phase:"Phase 1", range:"0 – 6 mois", items:[...]}` |
| `Partnership.jsx` | `partnership.points` | `string[5]` | `"Expertise métier et connaissance du secteur"` |
| `Partnership.jsx` | `partnership.quote` | `string` | citation |
| `Ambition.jsx` | `ambition.journey` | `string[5]` | `["Maroc","Afrique","Europe","Royaume-Uni","Asie"]` |
| `Ambition.jsx` | `ambition.footerRights` | `string` (template `{year}` remplacé par `new Date().getFullYear()`) | `"© {year} Intelligence Agency. Tous droits réservés."` |

### 2.2 Login (`pages/Login.jsx`)

| Variable | Type | Exemple | Composant |
|---|---|---|---|
| `DEMO_ACCOUNT` | `{username:string, password:string}` codé en dur dans le fichier (pas dans `dashboardData`/`translations`) | `{username:"admin_atlas-studio", password:"admin123"}` | `Login.jsx` |
| `email`, `password` | `string` (état local `useState`) | `""` | `Login.jsx` |
| `error` | `boolean` | `false` | `Login.jsx` |
| `t.auth.login.*` (13 clés : eyebrow, title, subtitle, emailLabel, passwordLabel, remember, forgot, submit, noAccount, createOne, invalidCredentials, demoTitle, demoHint, demoUsername, demoPassword, useDemo) | `string` | `"Se connecter"` | `Login.jsx` |

### 2.3 Register (`pages/Register.jsx`)

| Variable | Type | Exemple | Composant |
|---|---|---|---|
| `form` | `{name, company, email, password}: string` (état local) | `{name:"", company:"", email:"", password:""}` | `Register.jsx` |
| `agreed` | `boolean` | `false` | `Register.jsx` |
| `t.auth.register.*` (11 clés) | `string` | `"Créer le compte"` | `Register.jsx` |

### 2.4 Dashboard — rôle Superviseur (`pages/Dashboard.jsx` + `components/dashboard/*`)

Source : `t.dashboard.supervisor` (i18n, montants en **$**).

**Sidebar / rôle** :
| Variable | Type | Exemple | Composant |
|---|---|---|---|
| `d.roleSwitch.company`/`supervisor` | `string` | `"Administrateur d'entreprise"` / `"Superviseur global"` | `Dashboard.jsx` |
| `d.supervisor.sidebar` | `string[5]` | `["Aperçu plateforme","Entreprises","Facturation","Journal d'activité","Paramètres"]` | `Dashboard.jsx` |
| `companies` (état, initialisé depuis `t.dashboard.supervisor.companies`) | `{name,plan,users:number,mrr:string,status:'active'|'suspended'}[6]` | `{name:"Atlas Distribution", plan:"Enterprise", users:128, mrr:"4 200 $", status:"active"}` | `Dashboard.jsx`, `CompaniesPage.jsx`, `SupervisorOverview.jsx` |

**Vue d'ensemble (`SupervisorOverview.jsx`)** :
| Variable | Type | Exemple |
|---|---|---|
| `s.stats` | `{label,value,change}[4]` | `{label:"Entreprises totales", value:"24", change:"+3"}` |
| `s.mrrTrendMonths`/`mrrTrendValues` | `string[6]`/`number[6]` | `["Avr","Mai","Juin","Juil","Août","Sep"]` / `[32400,35100,37800,39900,42600,45180]` |
| `s.billing.plans` (via `planSegments`) | `{name,companies:number,revenue:string}[3]` | `{name:"Enterprise", companies:8, revenue:"32 400 $"}` |
| `s.companiesCols` | `string[6]` | `["Entreprise","Plan","Utilisateurs","MRR","Statut",""]` |
| `previewCompanies` (4 premières de `companies`) | idem `companies` | — |
| `s.activity` (10 items, preview = 5 premiers) | `{event:string,time:string,type:'company'|'billing'|'user'}[10]` | `{event:"Entreprise suspendue — Sahara Logistics", time:"il y a 12 min", type:"company"}` |

**Entreprises (`CompaniesPage.jsx`)** : mêmes `companies` + `query`/`filter` (état local recherche/filtre `all|active|suspended`), colonnes `s.companiesCols`, actions `Voir`/`Suspendre`/`Activer`.

**Facturation (`BillingPage.jsx`)** :
| Variable | Type | Exemple |
|---|---|---|
| stats calculés en dur dans le composant (`$45,180`, `21`, `1`) | `string` | `mrrLabel: "$45,180"` (⚠ hardcodé anglais/USD même en FR, incohérence i18n) |
| `b.plans` | `{name,companies:number,revenue:string}[3]` | — |
| `b.invoices` | `{company,invoice,amount:string,date:string,status:'paid'|'pending'|'overdue'}[5]` | `{company:"Atlas Distribution", invoice:"INV-2451", amount:"4 200 $", date:"1 sept. 2026", status:"paid"}` |

**Journal d'activité (`ActivityLogPage.jsx`)** : `s.activity` filtré par `type` (état local `filter`).

**Paramètres plateforme (`SettingsPage.jsx` sous `dashboard/`)** : champs de formulaire locaux uniquement (voir section 3), pas de données affichées hors placeholders (`platformName="Intelligence Logistique"`, `supportEmail="support@intelligence-logistique.com"`, toggles booléens).

### 2.5 Dashboard — rôle Company / "Intelligence Logistique" (`pages/LogisticsDashboard.jsx` + `components/logistics-dashboard/*`)

Source unique : `resources/js/data/dashboardData.js` (FR uniquement, **€**).

**TopBar** (`TopBar.jsx`) :
| Variable | Type | Exemple |
|---|---|---|
| `currentUser` | `{name,role,city,temperatureC:number}` | `{name:"Aymen Bahiaoui", role:"Administrateur", city:"Casablanca", temperatureC:22}` |
| `dateLabel`/`timeLabel` | calculés côté client via `new Date()`, pas des données serveur | — |

**SidebarNav** (`SidebarNav.jsx`) : `sidebarNav` — `{key,label,icon}[11]`, ex. `{key:"stock", label:"Stocks", icon:"Package"}`.

**Dashboard Home (`DashboardHome` interne à `LogisticsDashboard.jsx`)** :
| Variable | Type | Exemple | Composant |
|---|---|---|---|
| `kpis` | `{key,label,value:string,change:string,changeDirection:'up'|'down',changeGood:boolean,note,icon,color,highlight?:boolean}[4]` | `{key:"alerts", label:"Alertes", value:"7", change:"+3", changeDirection:"up", changeGood:false, highlight:true}` | `KpiCard.jsx` |
| `revenueKpi` | `{label,value,change,changeDirection,changeGood,sparkline:number[13]}` | `{label:"Chiffre d'affaires (30 jours)", value:"2 485 000 €", sparkline:[62,58,...,100]}` | `RevenueKpiCard.jsx` |
| `demandChartData` | `{date,ventesReelles:number,previsionsIA:number}[8]` | `{date:"5 Mai", ventesReelles:12800, previsionsIA:13000}` | `DemandChart.jsx` |
| `defaultActiveChartIndex` | `number` | `5` | `DemandChart.jsx` |
| `stockBreakdown` | `{label,value:number,color:hex}[5]` | `{label:"Produits finis", value:42, color:"#1e40af"}` | `StockDonut.jsx` |
| `stockTotalUnits` | `string` | `"248 500 u"` | `StockDonut.jsx` |
| `topProducts` | `{rank:number,sku,name,sales:number,change:string}[5]` | `{rank:1, sku:"A123", name:"Smartphone", sales:25680, change:"+12%"}` | `TopProducts.jsx` |
| `suppliers` | `{name,onTime:number,quality:number,score:number,level:'good'|'warning'|'critical'}[5]` | `{name:"Fournisseur X", onTime:98, quality:95, score:96, level:"good"}` | `SupplierTable.jsx` |
| `logisticsFlow` | `{key,label,percent:number,metric:string,color,icon}[5]` | `{key:"purchasing", label:"Achats", percent:98, metric:"12 450 commandes"}` | `LogisticsFlow.jsx` |
| `pendingDeliveries` | `number` | `3` | `LogisticsFlow.jsx` |
| `forecastData` | `{week,demandePrevue:number,ventesEstimees:number}[9]` | `{week:"S1", demandePrevue:14200, ventesEstimees:12800}` | `ForecastChart.jsx` |
| `aiRecommendations` | `{icon,color,title,subtitle}[3]` | `{title:"Augmenter la commande du produit A123", subtitle:"+ 18 500 unités..."}` | `AiRecommendations.jsx` |

**Rail droit (visible seulement sur l'onglet dashboard)** :
| Variable | Type | Exemple | Composant |
|---|---|---|---|
| `alertsFeed` | `{icon,color,title,detail,time}[5]` | `{title:"Risque de rupture", detail:"Produit A123 · Stock : 320 unités (seuil : 500)", time:"09:24"}` | `AlertsPanel.jsx` |
| `dailyTasks` | `{id,label,time,priority:'high'|null}[5]` | `{id:"t1", label:"Vérifier la commande #PO-4587", time:"09:00", priority:"high"}` | `TasksPanel.jsx` (état local `done{}` par tâche cochée) |
| `shipmentsTracking` | `{ref,route,status,statusColor,date}[5]` | `{ref:"#EXP-7842", route:"Casablanca → Tanger", status:"En cours", statusColor:"emerald", date:"12 Mai"}` | `ShipmentsPanel.jsx` |

**Stocks (`StockPage.jsx`)** : `stockStats` (`{key,label,value,change,changeDirection,changeGood,note,icon,color,highlight?}[4]`, ex. `{key:"low", label:"Stock faible", value:"18"}`), `stockItems` (`{sku,product,warehouse,stock:number,status:'ok'|'low'|'critical'}[8]`), `stockStatusLabels` (`{ok,low,critical}`).

**Entrepôts (`WarehousesPage.jsx` sous `logistics-dashboard/pages`)** : `warehouseStats[3]`, `warehousesList` (`{name,location,utilization:number,staff:number,status:'active'|'maintenance'}[6]`), `warehouseStatusLabels`.

**Achats (`PurchasingPage.jsx`)** : `purchasingStats[4]`, `purchaseOrders` (`{po,supplier,amount:string,status:'pending'|'approved'|'shipped'|'received',date}[6]`), `purchaseOrderStatusLabels`.

**Fournisseurs (`SuppliersPage.jsx` sous `pages/`)** : `supplierStats[4]`, `suppliersDirectory` (`{name,category,onTime:number,quality:number,score:number,level}[8]`).

**Transport (`TransportPage.jsx`)** : `transportStats[4]`, `fleet` (`{vehicle,driver,route,eta:string,status:'transit'|'idle'|'maintenance'}[8]`), `fleetStatusLabels`.

**Livraisons (`DeliveriesPage.jsx`)** : `deliveryStats[4]`, `deliveriesFull` (`{ref,route,status,statusColor,date}[8]`).

**Analyses (`AnalyticsPage.jsx`)** : `analyticsStats[4]`, `categoryPerformance` (`{label,value:number,revenue:string}[5]`), `analyticsInsights` (`{icon,color,title,subtitle}[3]`).

**Prévisions IA (`ForecastPage.jsx`)** : `forecastPageStats[4]`, `stockoutRisks` (`{sku,product,daysLeft:number,recommendedQty:number}[4]`), plus `DemandChart` réutilisé.

**Rapports (`ReportsPage.jsx`)** : `reportCategories` (`{id,icon,title,description}[6]`), `recentReports` (`{name,date,size}[3]`).

**Paramètres (`logistics-dashboard/pages/SettingsPage.jsx`)** : `settingsProfile` (`{name,email,role,company,sector}`), `settingsIntegrations` (`{name,status:'connected'|'notConnected'}[4]`) — champs éditables en état local uniquement, aucune sauvegarde réelle (voir section 3).

### 2.6 Composants orphelins (non affichés, code mort) sous `components/dashboard/`

Consomment `t.dashboard.*` (i18n, montants $) mais **ne sont jamais rendus** :
- `CompanyOverview.jsx` : référence `d.chartOrders`, `d.chartDays`, `d.shipmentsByStatusTitle`, `d.shipmentStatus` — **ces clés n'existent pas** dans `translations.js` (seules `chartActual`/`chartForecast`/`chartMonths` existent). Ce composant est donc cassé s'il était monté.
- `InventoryPage.jsx` → `t.dashboard.inventory` (stats, `items[6]` avec `sku,product,warehouse,stock,status`).
- `WarehousesPage.jsx` (dashboard) → `t.dashboard.warehouses`.
- `TransportationPage.jsx` (dashboard) → `t.dashboard.transportation`.
- `SuppliersPage.jsx` (dashboard) → `t.dashboard.suppliers`.
- `AIAgentsPage.jsx` (dashboard) → `t.dashboard.aiAgentsPage` + `t.aiAgents.agents`.
- `CompanySettingsPage.jsx` → `t.dashboard.companySettings`.

Ces composants dupliquent quasi exactement les pages actives de `logistics-dashboard/pages/` mais avec le jeu de données i18n (anglais/dollars) au lieu de `dashboardData.js` (français/euros).

---

## 3. Formulaires et boutons d'action

| Page | Champs | Type d'input | Action métier présumée |
|---|---|---|---|
| Login (`pages/Login.jsx`) | `email` (texte libre, label "Nom d'utilisateur ou email"), `password` | `text`, `password` | Bouton **"Se connecter"** → compare en clair côté client à `DEMO_ACCOUNT` ; succès → `navigate("/dashboard")` ; échec → affiche `invalidCredentials`. **Aucun appel réseau.** Présume : authentification utilisateur (à remplacer par un vrai login Laravel/session). |
| Login | Case à cocher "Se souvenir de moi" | `checkbox` (non contrôlée fonctionnellement, ne fait rien) | Présume : persistance de session ("remember me" Laravel). |
| Login | Lien "Mot de passe oublié ?" | `<a href="#">` | Présume : flux de réinitialisation de mot de passe (non implémenté). |
| Login | Bouton "Remplir avec le compte démo" | `button` | Pré-remplit les champs avec `DEMO_ACCOUNT` (aucune action serveur). |
| Register (`pages/Register.jsx`) | `name` (Nom complet), `company` (Entreprise), `email`, `password` | `text`, `text`, `email`, `password` | Bouton **"Créer le compte"** → **ne valide rien côté serveur**, `navigate("/dashboard")` inconditionnellement. Présume : création de compte + société associée (multi-tenant), à implémenter réellement côté Laravel. |
| Register | Case à cocher obligatoire "J'accepte les Conditions d'utilisation…" | `checkbox` (required) | Présume : consentement légal à tracer. |
| Dashboard superviseur → Entreprises (`CompaniesPage.jsx`) | Recherche (`query`), filtre segmenté (`all/active/suspended`) | `text`, boutons segmentés | Filtrage côté client uniquement. |
| Dashboard superviseur → Entreprises | Bouton **"Voir"** (`Eye`) par ligne | `button` | `onManageCompany(name)` → bascule le superviseur en vue "Company" pour cette société (impersonation / vue déléguée). |
| Dashboard superviseur → Entreprises | Bouton **"Suspendre"/"Activer"** par ligne | `button` | `onToggleStatus(name)` → toggle local du champ `status` de la société (present dans le state React, pas persisté). Présume : suspension d'un tenant. |
| Dashboard superviseur → Journal d'activité | Filtres segmentés `all/company/billing/user` | boutons | Filtrage client-side d'un tableau statique. |
| Dashboard superviseur → Paramètres plateforme (`dashboard/SettingsPage.jsx`) | `platformName`, `supportEmail` (texte), 2 toggles sécurité (2FA, timeout session), 2 toggles notifications | `text`, `email`, toggles custom | Bouton **"Enregistrer"** → `setSaved(true)` pendant 2s, **aucune persistance réelle**. Présume : mise à jour de configuration plateforme globale. |
| LogisticsDashboard → en-tête bandeau "Vue en tant que X" | — | Bouton **"Retour à la plateforme"** | `onBackToPlatform()` → repasse le rôle à `supervisor`. |
| LogisticsDashboard → SidebarNav | — | Bouton **"Mode superviseur global →"** | `onSwitchToSupervisor()` → passe `role="supervisor"`. |
| LogisticsDashboard → TopBar | Champ recherche globale (`Ctrl+K`) | `text`, placeholder "Rechercher un produit, commande, fournisseur, entrepôt…" | Pas de logique de recherche branchée (juste focus au raccourci clavier). |
| LogisticsDashboard → TopBar | Menu profil → **"Déconnexion"** | `button` | `navigate("/")` — pas d'appel de déconnexion serveur. |
| TasksPanel (rail droit) | Case à cocher par tâche | `li[role=checkbox]` custom | Toggle local `done{taskId:boolean}`, non persisté. Présume : marquage de tâche complétée. |
| Paramètres (logistics-dashboard `pages/SettingsPage.jsx`) | `name`, `email` (profil) ; `company`, `sector` (Entreprise, texte) ; `role` (désactivé) ; 3 toggles notifications ; boutons "Connecter" par intégration | `text`, `email`, `text` (disabled), toggles, `button` | Bouton **"Enregistrer les modifications"** → `setSaved(true)` 2s, pas de persistance. Bouton "Connecter" → passe le statut d'une intégration à `connected` localement. |
| Company Settings orphelin (`dashboard/CompanySettingsPage.jsx`) | `companyName`, `industry` (texte), 2 toggles, boutons "Connecter" | idem | Composant mort, jamais affiché — même logique que ci-dessus mais namespace i18n. |
| Navbar (Landing) | Toggle langue EN/FR, toggle thème clair/sombre | `button` | Changements d'état client (localStorage), pas de compte serveur. |

---

## 4. Données mockées / hardcodées / fixtures

| Source | Nature |
|---|---|
| `resources/js/data/dashboardData.js` (749 lignes) | Fixture principale de tout le dashboard "Company" (`LogisticsDashboard`) : `sidebarNav`, `currentUser`, `kpis`, `revenueKpi`, `demandChartData`, `stockBreakdown`, `stockTotalUnits`, `topProducts`, `suppliers`, `logisticsFlow`, `pendingDeliveries`, `forecastData`, `aiRecommendations`, `alertsFeed`, `dailyTasks`, `shipmentsTracking`, `stockStats`, `stockStatusLabels`, `stockItems`, `warehouseStats`, `warehouseStatusLabels`, `warehousesList`, `purchasingStats`, `purchaseOrderStatusLabels`, `purchaseOrders`, `supplierStats`, `suppliersDirectory`, `transportStats`, `fleetStatusLabels`, `fleet`, `deliveryStats`, `deliveriesFull`, `analyticsStats`, `categoryPerformance`, `analyticsInsights`, `forecastPageStats`, `stockoutRisks`, `reportCategories`, `recentReports`, `settingsProfile`, `settingsIntegrations`. Toutes des données métier (stocks, fournisseurs, transport, achats...) en français, en dur. |
| `resources/js/i18n/translations.js` (1291 lignes) | Dictionnaire i18n `en`/`fr` complet : contenu marketing de la Landing + **toutes les données du dashboard "Superviseur"** (`dashboard.supervisor.*` : companies, activity, billing.invoices, billing.plans, mrrTrendValues...) + les données des composants orphelins `dashboard.inventory/warehouses/transportation/suppliers/aiAgentsPage/companySettings`. C'est à la fois un fichier de traduction ET un fichier de fixtures métier — les deux responsabilités sont mélangées. |
| `DEMO_ACCOUNT` dans `pages/Login.jsx` | Identifiants de démo en dur : `{username:"admin_atlas-studio", password:"admin123"}`. |
| Texte "Bonjour Ihab 👋" dans `LogisticsDashboard.jsx` (`PageHeader`) | Nom d'utilisateur en dur, différent de `currentUser.name` ("Aymen Bahiaoui") utilisé dans `TopBar.jsx` — incohérence de nom d'utilisateur affiché selon le composant. |
| Texte "Vue en tant que {viewedCompany} · Superviseur global" et "Retour à la plateforme" dans `LogisticsDashboard.jsx` | Chaînes françaises en dur (hors i18n), alors que le reste du superviseur est i18n. |
| Stats en dur dans `BillingPage.jsx` (dashboard superviseur) | `{ mrrLabel: "$45,180", activeSubsLabel: "21", overdueLabel: "1" }` — valeurs numériques codées directement dans le composant plutôt que dans `translations.js`. |
| Avatar initiales "JD" (Dashboard.jsx supervisor header) et "IC" (TopBar.jsx) | Initiales d'utilisateur en dur, ne correspondant à aucun nom affiché ailleurs (Jane Doe ? vs Aymen Bahiaoui / Ihab). |
| `now = new Date()` dans `TopBar.jsx` | Date/heure "en direct" calculées côté client (pas une fixture, mais pas une donnée serveur non plus) pour `dateLabel`/`timeLabel`. |
| Textes de mise à jour "Dernière synchronisation : 14:28" (`SidebarNav.jsx`), badge notification "3" (`TopBar.jsx`), badge "Système opérationnel" | Valeurs statiques simulant un statut temps réel. |

---

## 5. Composants réutilisables

| Fichier | Composant | Props (destructurées) | Type inféré |
|---|---|---|---|
| `components/logistics-dashboard/KpiCard.jsx` | `KpiCard` | `kpi` | `{key,label,value:string,change:string,changeDirection:'up'|'down',changeGood:boolean,note:string,icon:string,color:string,highlight?:boolean}` |
| `components/logistics-dashboard/RevenueKpiCard.jsx` | `RevenueKpiCard` | *(aucune, lit `revenueKpi` directement importé)* | — |
| `components/dashboard/TrendChart.jsx` | `TrendChart` | `values`, `labels`, `formatValue` | `values:number[]`, `labels:string[]`, `formatValue:(v:number)=>string` (défaut identité) |
| `components/dashboard/SegmentedBar.jsx` | `SegmentedBar` | `segments` | `{label:string,value:number,colorClass:string,displayValue?:string|number}[]` |
| `components/logistics-dashboard/StockDonut.jsx` | `StockDonut` | *(aucune, lit `stockBreakdown`/`stockTotalUnits` importés)* | — |
| `components/logistics-dashboard/DemandChart.jsx` | `DemandChart` | *(aucune, lit `demandChartData` importé)* | — |
| `components/logistics-dashboard/ForecastChart.jsx` | `ForecastChart` | *(aucune, lit `forecastData` importé)* | — |
| `components/logistics-dashboard/AlertsPanel.jsx` | `AlertsPanel` | *(aucune, lit `alertsFeed` importé)* | — |
| `components/logistics-dashboard/TasksPanel.jsx` | `TasksPanel` | *(aucune, lit `dailyTasks` importé)*, état interne `done` | — |
| `components/logistics-dashboard/ShipmentsPanel.jsx` | `ShipmentsPanel` | *(aucune, lit `shipmentsTracking` importé)* | — |
| `components/logistics-dashboard/SupplierTable.jsx` | `SupplierTable` | *(aucune, lit `suppliers` importé)* | — |
| `components/logistics-dashboard/TopProducts.jsx` | `TopProducts` | *(aucune, lit `topProducts` importé)* | — |
| `components/logistics-dashboard/AiRecommendations.jsx` | `AiRecommendations` | *(aucune, lit `aiRecommendations` importé)* | — |
| `components/logistics-dashboard/LogisticsFlow.jsx` | `LogisticsFlow` | *(aucune, lit `logisticsFlow`/`pendingDeliveries` importés)* | — |
| `components/logistics-dashboard/SidebarNav.jsx` | `SidebarNav` | `className`, `active`, `onSelect`, `onSwitchToSupervisor` | `className?:string`, `active:string` (clé de nav), `onSelect:(key:string)=>void`, `onSwitchToSupervisor?:()=>void` |
| `components/logistics-dashboard/TopBar.jsx` | `TopBar` | `onMenuClick` | `onMenuClick:()=>void` |
| `components/logistics-dashboard/Footer.jsx` | `Footer` | *(aucune)* | — |
| `components/dashboard/CompaniesPage.jsx` | `CompaniesPage` | `companies`, `onToggleStatus`, `onManageCompany` | `companies:{name,plan,users:number,mrr:string,status:'active'|'suspended'}[]`, `onToggleStatus:(name:string)=>void`, `onManageCompany:(name:string)=>void` |
| `components/dashboard/SupervisorOverview.jsx` | `SupervisorOverview` | `companies`, `onToggleStatus`, `onManageCompany`, `onNavigate` | idem + `onNavigate:(index:number)=>void` |
| `components/Reveal.jsx` | `Reveal` | `children`, `delay`, `y`, `className`, `as` | `delay?:number(0)`, `y?:number(24)`, `className?:string`, `as?:string('div')` — wrapper d'animation `framer-motion` |
| `components/SlideNumber.jsx` | `SlideNumber` | `n` | `n:string` (ex. `"01"`) |
| `components/SectionHeading.jsx` | `SectionHeading` | `eyebrow`, `title`, `description`, `center` | `eyebrow?:string`, `title:string`, `description?:string`, `center?:boolean(false)` |
| `components/ThemeToggle.jsx` | `ThemeToggle` | `className` | `className?:string` — consomme `useTheme()` |
| `components/AuthLayout.jsx` | `AuthLayout` | `children` | wrapper de mise en page pour Login/Register |
| `components/Logo.jsx` | `Logo` | `className`, `onLight` | `className?:string`, `onLight?:boolean(false)` — bascule l'image selon le thème |
| `theme/ThemeContext.jsx` | `ThemeProvider`/`useTheme` | — | expose `{theme:'light'|'dark', setTheme, toggle}`, persisté `localStorage["il-theme"]` |
| `i18n/LanguageContext.jsx` | `LanguageProvider`/`useLanguage` | — | expose `{lang:'en'|'fr', setLang, toggle, t}`, persisté `localStorage["il-lang"]` |

---

## 6. Contrat de props Inertia proposé par page

Ces interfaces reprennent **exactement** les noms de variables/champs déjà utilisés dans le code (imports depuis `dashboardData.js` ou clés `t.xxx`), pour un remplacement à l'identique par des props Inertia sans toucher au JSX.

```ts
// --- Landing (page "/") ---
// Option recommandée : garder translations.js tel quel côté frontend (contenu marketing statique),
// donc PAS de props Inertia nécessaires pour cette page dans un premier temps.
interface LandingProps {}

// --- Login ("/login") ---
interface LoginProps {
  // Le formulaire poste vers une route Laravel (ex. POST /login) ; pas de props d'affichage nécessaires
  // au-delà des erreurs de validation retournées par Inertia (errors.email, errors.password).
}

// --- Register ("/register") ---
interface RegisterProps {
  // idem : POST /register, erreurs via Inertia errors bag (errors.name, errors.company, errors.email, errors.password)
}

// --- Dashboard : rôle "supervisor" ---
interface SupervisorDashboardProps {
  companies: {
    name: string;
    plan: string;          // ex. "Enterprise" | "Pro" | "Starter"
    users: number;
    mrr: string;            // valeur déjà formatée (ex. "4 200 $")
    status: "active" | "suspended";
  }[];
  stats: { label: string; value: string; change: string }[]; // 4 KPI overview
  mrrTrendMonths: string[];
  mrrTrendValues: number[];
  activity: {
    event: string;
    time: string;
    type: "company" | "billing" | "user";
  }[];
  billing: {
    mrrLabel: string;
    activeSubsLabel: string;
    overdueLabel: string;
    plans: { name: string; companies: number; revenue: string }[];
    invoices: {
      company: string;
      invoice: string;
      amount: string;
      date: string;
      status: "paid" | "pending" | "overdue";
    }[];
  };
}

// --- Dashboard : rôle "company" / LogisticsDashboard (page d'accueil "dashboard") ---
interface LogisticsDashboardHomeProps {
  currentUser: { name: string; role: string; city: string; temperatureC: number };
  kpis: {
    key: string;
    label: string;
    value: string;
    change: string;
    changeDirection: "up" | "down";
    changeGood: boolean;
    note: string;
    icon: string;
    color: string;
    highlight?: boolean;
  }[];
  revenueKpi: {
    label: string;
    value: string;
    change: string;
    changeDirection: "up" | "down";
    changeGood: boolean;
    sparkline: number[];
  };
  demandChartData: { date: string; ventesReelles: number; previsionsIA: number }[];
  defaultActiveChartIndex: number;
  stockBreakdown: { label: string; value: number; color: string }[];
  stockTotalUnits: string;
  topProducts: { rank: number; sku: string; name: string; sales: number; change: string }[];
  suppliers: { name: string; onTime: number; quality: number; score: number; level: "good" | "warning" | "critical" }[];
  logisticsFlow: { key: string; label: string; percent: number; metric: string; color: string; icon: string }[];
  pendingDeliveries: number;
  forecastData: { week: string; demandePrevue: number; ventesEstimees: number }[];
  aiRecommendations: { icon: string; color: string; title: string; subtitle: string }[];
  alertsFeed: { icon: string; color: string; title: string; detail: string; time: string }[];
  dailyTasks: { id: string; label: string; time: string; priority: "high" | null }[];
  shipmentsTracking: { ref: string; route: string; status: string; statusColor: string; date: string }[];
}

// --- Stock ---
interface StockPageProps {
  stockStats: LogisticsDashboardHomeProps["kpis"]; // même shape
  stockItems: { sku: string; product: string; warehouse: string; stock: number; status: "ok" | "low" | "critical" }[];
  stockStatusLabels: Record<"ok" | "low" | "critical", string>;
}

// --- Entrepôts ---
interface WarehousesPageProps {
  warehouseStats: LogisticsDashboardHomeProps["kpis"];
  warehousesList: { name: string; location: string; utilization: number; staff: number; status: "active" | "maintenance" }[];
  warehouseStatusLabels: Record<"active" | "maintenance", string>;
}

// --- Achats ---
interface PurchasingPageProps {
  purchasingStats: LogisticsDashboardHomeProps["kpis"];
  purchaseOrders: { po: string; supplier: string; amount: string; status: "pending" | "approved" | "shipped" | "received"; date: string }[];
  purchaseOrderStatusLabels: Record<"pending" | "approved" | "shipped" | "received", string>;
}

// --- Fournisseurs ---
interface SuppliersPageProps {
  supplierStats: LogisticsDashboardHomeProps["kpis"];
  suppliersDirectory: { name: string; category: string; onTime: number; quality: number; score: number; level: "good" | "warning" | "critical" }[];
}

// --- Transport ---
interface TransportPageProps {
  transportStats: LogisticsDashboardHomeProps["kpis"];
  fleet: { vehicle: string; driver: string; route: string; eta: string; status: "transit" | "idle" | "maintenance" }[];
  fleetStatusLabels: Record<"transit" | "idle" | "maintenance", string>;
}

// --- Livraisons ---
interface DeliveriesPageProps {
  deliveryStats: LogisticsDashboardHomeProps["kpis"];
  deliveriesFull: { ref: string; route: string; status: string; statusColor: string; date: string }[];
}

// --- Analyses ---
interface AnalyticsPageProps {
  analyticsStats: LogisticsDashboardHomeProps["kpis"];
  categoryPerformance: { label: string; value: number; revenue: string }[];
  analyticsInsights: { icon: string; color: string; title: string; subtitle: string }[];
  forecastData: LogisticsDashboardHomeProps["forecastData"]; // réutilisé par ForecastChart
}

// --- Prévisions IA ---
interface ForecastPageProps {
  forecastPageStats: LogisticsDashboardHomeProps["kpis"];
  stockoutRisks: { sku: string; product: string; daysLeft: number; recommendedQty: number }[];
  demandChartData: LogisticsDashboardHomeProps["demandChartData"];
  defaultActiveChartIndex: number;
}

// --- Rapports ---
interface ReportsPageProps {
  reportCategories: { id: string; icon: string; title: string; description: string }[];
  recentReports: { name: string; date: string; size: string }[];
}

// --- Paramètres (company) ---
interface SettingsPageProps {
  settingsProfile: { name: string; email: string; role: string; company: string; sector: string };
  settingsIntegrations: { name: string; status: "connected" | "notConnected" }[];
}
```

---

## 7. Questions bloquantes

1. **Deux systèmes de données concurrents pour le "dashboard company"** : `dashboardData.js` (FR, €, activement utilisé par `LogisticsDashboard`) vs `translations.js → dashboard.*` (EN/FR, $, utilisé uniquement par des composants orphelins jamais montés : `CompanyOverview`, `InventoryPage`, `WarehousesPage`, `TransportationPage`, `SuppliersPage`, `AIAgentsPage`, `CompanySettingsPage`). **Faut-il supprimer ces composants morts, ou l'un des deux jeux de données doit-il alimenter le futur backend ?** Sans réponse, impossible de savoir si ce code mort doit être ignoré ou ressuscité.
2. **`CompanyOverview.jsx` référence des clés inexistantes** (`d.chartOrders`, `d.chartDays`, `d.shipmentsByStatusTitle`, `d.shipmentStatus`) absentes de `translations.js`. Ce composant planterait s'il était rendu — signe qu'il est abandonné, mais à confirmer avant de le considérer comme référence pour un contrat de props.
3. **Devise incohérente** : la Landing et `dashboardData.js` sont en euros (marché marocain mentionné dans les commentaires), mais tout le namespace `dashboard.supervisor` (i18n) est en dollars US, y compris en version française ("4 200 $"). Quelle devise fait foi pour la facturation SaaS réelle (le "superviseur" gère la plateforme elle-même, probablement multi-devises/multi-pays) ?
4. **Rôles "supervisor" vs "company" : portée fonctionnelle floue.** Le superviseur gère des "entreprises" (tenants SaaS, plans, MRR, facturation) — cela ressemble à un panneau d'administration de la plateforme elle-même (multi-tenant SaaS admin), distinct du dashboard opérationnel logistique d'une entreprise cliente. Est-ce bien l'intention (2 produits dans 1 : back-office SaaS + app métier logistique) ? Le bouton "Voir" sur une entreprise bascule le superviseur en vue "company" avec un bandeau d'impersonation — cela nécessite-t-il une vraie fonctionnalité d'impersonation côté Laravel (ex. Laravel Sanctum + `actingAs`), avec permissions dédiées ?
5. **Authentification actuelle 100% factice** : `Login.jsx` compare des identifiants en clair côté client à une constante `DEMO_ACCOUNT`, sans aucun appel réseau ; `Register.jsx` ne valide rien et redirige toujours vers `/dashboard`. Aucune notion de session, token, ou rôle n'est transmise au moment de la connexion — **comment le futur backend Laravel doit-il déterminer si l'utilisateur connecté est "supervisor" ou "company" ?** Rien dans le frontend actuel ne relie l'identité de connexion au rôle affiché (le rôle est un simple `useState("company")` par défaut, changeable librement via un bouton dans la sidebar, sans contrôle d'accès).
6. **`i18n` : portée réelle de la traduction anglaise.** Toute la Landing + Login/Register + dashboard superviseur ont une traduction anglaise complète et fonctionnelle (toggle EN/FR persistant). Mais le dashboard "company" (`LogisticsDashboard`, le plus riche en données métier) n'est **jamais traduit** (données 100% françaises, codées en dur, sans passer par `t`). Le produit final doit-il être multilingue partout (et donc `dashboardData.js` doit être migré dans `translations.js` ou équivalent backend-i18n), ou le dashboard métier reste-t-il volontairement français uniquement (marché cible marocain) ?
7. **Incohérences de nom d'utilisateur affiché** : `"Bonjour Ihab 👋"` (texte en dur dans `LogisticsDashboard.jsx`), `currentUser.name = "Aymen Bahiaoui"` (`dashboardData.js`, affiché dans `TopBar`), avatar "IC" (initiales ne correspondant à aucun des deux noms), et côté superviseur avatar "JD" / `t.dashboard.welcome = "Content de vous revoir, Jane"`. Quel est le nom d'utilisateur réel à afficher une fois l'authentification branchée, et ces textes en dur doivent-ils devenir des props dynamiques (`auth.user.name`) ?
8. **Aucune pagination, tri, ni recherche fonctionnelle réelle** sur les tableaux (stocks, fournisseurs, flotte, commandes, factures...) : les champs de recherche existants (ex. `TopBar` recherche globale, `CompaniesPage` recherche par nom) ne filtrent qu'un tableau statique en mémoire ou ne font rien du tout. Le futur backend doit-il exposer une pagination/recherche serveur (Inertia + Laravel), et si oui avec quels filtres exacts par table (le frontend ne donne aucun indice sur des filtres avancés au-delà de statut) ?
9. **Actions "Suspendre/Activer" une entreprise, "Connecter" une intégration, cases à cocher de tâches** ne persistent que dans le state React (perdu au rechargement). Ces actions doivent-elles déclencher de vraies requêtes Inertia (`router.post`, etc.) avec effets de bord serveur (ex. suspension réelle d'un tenant, désactivation d'accès) ? Le comportement métier exact (ex. que se passe-t-il pour les utilisateurs d'une entreprise suspendue) n'est pas déductible du frontend.
10. **Distinction peu claire entre les données "temps réel" simulées** (badge notification "3", "Système opérationnel", "Dernière synchronisation : 14:28", température "22°C à Casablanca") et les données métier réelles. Ces éléments doivent-ils être branchés sur de vraies sources (météo externe, websockets de synchronisation) ou simplement retirés/simplifiés côté backend V1 ?
11. **Écarts de statuts entre pages similaires** : `stockStatusLabels` utilise `ok|low|critical`, mais `dashboard.inventory.statusOptions` (composant orphelin) utilise les mêmes clés — cohérent ici, mais `deliveriesFull`/`shipmentsTracking` utilisent un champ libre `status` (chaîne déjà traduite, ex. `"En cours"`, `"Livrée"`, `"Retardée"`) plutôt qu'une clé + label séparés comme les autres tableaux (`status` + `xStatusLabels`). Faut-il harmoniser tous les statuts vers le pattern clé+label (recommandé pour un contrat d'API propre), ce qui impliquerait de modifier `dashboardData.js` (donc potentiellement le rendu, si `statusColor` doit être déduit d'une nouvelle clé) ?
12. **Le champ `icon` est une chaîne (nom de composant Lucide, ex. `"Boxes"`, `"AlertTriangle"`)** stockée dans les données plutôt qu'un composant réel — very implicite, mappé manuellement dans chaque composant consommateur (`icons = { Boxes, ... }`). Le backend doit-il continuer à renvoyer des noms d'icônes Lucide en string (couplage frontend/liste d'icônes disponibles), ou une autre convention est-elle attendue ?
13. **`AuthLayout`/`Navbar` n'exposent aucune notion d'utilisateur connecté** (pas de menu utilisateur sur la Landing, pas de garde de route pour `/dashboard` — n'importe qui peut naviguer directement vers `/dashboard` sans jamais passer par `/login`). Le futur Laravel/Inertia doit-il ajouter un middleware d'authentification bloquant, sachant que le frontend actuel ne présente aucune redirection ni état de chargement pour un utilisateur non authentifié ?
