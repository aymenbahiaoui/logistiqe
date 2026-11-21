// Translations for the main dashboard page (Pages/LogisticsDashboard.jsx and
// the cards it renders). Consumed through `useT(dashboardDict)`.
//
// `data` maps the French source strings of the mock datasets
// (data/dashboardData.js) and of server-sent KPI labels to their translation;
// use `tr(t, text)` — it falls back to the original text, so French needs no
// entries and unknown server strings are shown untouched.

import { pagesData } from "./pagesData";

export const dashboardDict = {
  fr: {
    greeting: "Bonjour",
    overview: "Voici un aperçu global de votre chaîne logistique aujourd'hui.",
    closeMenu: "Fermer le menu",
    seeAll: "Voir tout",
    alertsTitle: "Alertes & Notifications",
    aiTitle: "Recommandations IA",
    demandTitle: "Évolution de la demande et des ventes",
    realSales: "Ventes réelles",
    aiForecast: "Prévisions IA",
    stockSplit: "Répartition des stocks",
    totalStock: "Stock total",
    topProducts: "Top produits (ventes)",
    product: "Produit",
    sales: "Ventes",
    evolution: "Évol.",
    supplierPerf: "Performance des fournisseurs",
    supplier: "Fournisseur",
    delivery: "Livraison",
    deliveryOnTime: "Livraison à temps",
    quality: "Qualité",
    score: "Score",
    globalScore: "Score global",
    flowTitle: "Flux logistique global",
    pendingDeliveries: "Livraisons en attente",
    tasksTitle: "Tâches du jour",
    highPriority: "Priorité haute",
    shipmentsTitle: "Suivi des expéditions",
    tagline: "Une plateforme, toutes vos données. Une seule intelligence.",
    security: "Sécurité & Confidentialité",
    support: "Support 24/24",
    data: {},
  },
  en: {
    greeting: "Hello",
    overview: "Here is an overview of your supply chain today.",
    closeMenu: "Close menu",
    seeAll: "See all",
    alertsTitle: "Alerts & Notifications",
    aiTitle: "AI Recommendations",
    demandTitle: "Demand and sales trend",
    realSales: "Actual sales",
    aiForecast: "AI forecast",
    stockSplit: "Stock breakdown",
    totalStock: "Total stock",
    topProducts: "Top products (sales)",
    product: "Product",
    sales: "Sales",
    evolution: "Trend",
    supplierPerf: "Supplier performance",
    supplier: "Supplier",
    delivery: "Delivery",
    deliveryOnTime: "On-time delivery",
    quality: "Quality",
    score: "Score",
    globalScore: "Overall score",
    flowTitle: "End-to-end logistics flow",
    pendingDeliveries: "Pending deliveries",
    tasksTitle: "Today's tasks",
    highPriority: "High priority",
    shipmentsTitle: "Shipment tracking",
    tagline: "One platform, all your data. One intelligence.",
    security: "Security & Privacy",
    support: "24/24 Support",
    data: {
      // KPIs (server keys are matched in KpiCard; labels kept for the mock set)
      "Stock total": "Total stock",
      "Commandes en cours": "Orders in progress",
      "Livraisons en cours": "Deliveries in progress",
      "Alertes": "Alerts",
      "Chiffre d'affaires (30 jours)": "Revenue (30 days)",
      "vs. semaine dernière": "vs. last week",
      "nouvelles alertes": "new alerts",
      "Taux de rupture": "Stockout rate",
      "Taux de surstock": "Overstock rate",
      "Rotation moyenne": "Average turnover",
      "Couverture moyenne": "Average coverage",
      "produits actifs en risque de rupture": "active products at risk of stockout",
      "produits actifs en surstock": "active products overstocked",
      "chiffre d'affaires / valeur de stock, portefeuille actif": "revenue / stock value, active portfolio",
      "jours de ventes couverts par le stock actuel": "days of sales covered by current stock",
      // stock split
      "Produits finis": "Finished goods",
      "Matières premières": "Raw materials",
      "En cours de production": "Work in progress",
      "Consommables": "Consumables",
      "Autres": "Other",
      // products
      "Smartphone": "Smartphone",
      "Casque audio": "Headphones",
      "Chaussures": "Shoes",
      "Sac à dos": "Backpack",
      "Montre": "Watch",
      // suppliers
      "Fournisseur X": "Supplier X",
      "Fournisseur Y": "Supplier Y",
      "Fournisseur Z": "Supplier Z",
      "Fournisseur A": "Supplier A",
      "Fournisseur B": "Supplier B",
      // flow
      "Achats": "Purchasing",
      "Stock": "Stock",
      "Entrepôt": "Warehouse",
      "Transport": "Transport",
      "Livraison": "Delivery",
      "12 450 commandes": "12,450 orders",
      "248 500 unités": "248,500 units",
      "6 entrepôts": "6 warehouses",
      "38 expéditions": "38 shipments",
      "28 livraisons": "28 deliveries",
      // AI recommendations
      "Augmenter la commande du produit A123": "Increase the order for product A123",
      "+ 18 500 unités (risque de rupture dans 97 jours)": "+ 18,500 units (stockout risk in 97 days)",
      "Transfert de stock entre entrepôts": "Stock transfer between warehouses",
      "Casablanca → Rabat (3 200 unités)": "Casablanca → Rabat (3,200 units)",
      "Promotion recommandée": "Recommended promotion",
      "Produit C789 (-15 % pour booster les ventes)": "Product C789 (-15% to boost sales)",
      // alerts (mock fallback)
      "Risque de rupture": "Stockout risk",
      "DLC courte": "Short shelf life",
      "Retard fournisseur": "Supplier delay",
      "Livraison en cours": "Delivery in progress",
      "Nouvelle commande client": "New customer order",
      // tasks
      "Vérifier la commande #PO-4587": "Check order #PO-4587",
      "Confirmer la livraison #LIV-7842": "Confirm delivery #LIV-7842",
      "Analyser la performance fournisseur X": "Review supplier X performance",
      "Mettre à jour les prévisions de la demande": "Update demand forecasts",
      "Générer le rapport hebdomadaire": "Generate the weekly report",
      // shipments
      "En cours": "In progress",
      "En transit": "In transit",
      "Préparation": "Preparing",
      "Casablanca → Tanger": "Casablanca → Tangier",
      "Casablanca → Rabat": "Casablanca → Rabat",
      "Agadir → Marrakech": "Agadir → Marrakech",
      "Tanger → Paris": "Tangier → Paris",
      "Fès → Lyon": "Fez → Lyon",
      // dates
      "Mai": "May",
    },
  },
  ar: {
    greeting: "مرحباً",
    overview: "إليك نظرة عامة على سلسلتك اللوجستية اليوم.",
    closeMenu: "إغلاق القائمة",
    seeAll: "عرض الكل",
    alertsTitle: "التنبيهات والإشعارات",
    aiTitle: "توصيات الذكاء الاصطناعي",
    demandTitle: "تطور الطلب والمبيعات",
    realSales: "المبيعات الفعلية",
    aiForecast: "توقعات الذكاء الاصطناعي",
    stockSplit: "توزيع المخزون",
    totalStock: "إجمالي المخزون",
    topProducts: "أفضل المنتجات (المبيعات)",
    product: "المنتج",
    sales: "المبيعات",
    evolution: "التطور",
    supplierPerf: "أداء الموردين",
    supplier: "المورد",
    delivery: "التسليم",
    deliveryOnTime: "التسليم في الوقت",
    quality: "الجودة",
    score: "النتيجة",
    globalScore: "النتيجة الإجمالية",
    flowTitle: "التدفق اللوجستي الشامل",
    pendingDeliveries: "تسليمات قيد الانتظار",
    tasksTitle: "مهام اليوم",
    highPriority: "أولوية عالية",
    shipmentsTitle: "تتبع الشحنات",
    tagline: "منصة واحدة، كل بياناتك. ذكاء واحد.",
    security: "الأمان والخصوصية",
    support: "دعم على مدار الساعة",
    data: {
      "Stock total": "إجمالي المخزون",
      "Commandes en cours": "الطلبات الجارية",
      "Livraisons en cours": "التسليمات الجارية",
      "Alertes": "التنبيهات",
      "Chiffre d'affaires (30 jours)": "رقم المعاملات (30 يوماً)",
      "vs. semaine dernière": "مقارنة بالأسبوع الماضي",
      "nouvelles alertes": "تنبيهات جديدة",
      "Taux de rupture": "معدل نفاد المخزون",
      "Taux de surstock": "معدل فائض المخزون",
      "Rotation moyenne": "متوسط دوران المخزون",
      "Couverture moyenne": "متوسط التغطية",
      "produits actifs en risque de rupture": "منتجات نشطة معرضة لنفاد المخزون",
      "produits actifs en surstock": "منتجات نشطة بفائض مخزون",
      "chiffre d'affaires / valeur de stock, portefeuille actif": "رقم المعاملات / قيمة المخزون، المحفظة النشطة",
      "jours de ventes couverts par le stock actuel": "أيام المبيعات التي يغطيها المخزون الحالي",
      "Produits finis": "منتجات نهائية",
      "Matières premières": "مواد أولية",
      "En cours de production": "قيد الإنتاج",
      "Consommables": "مستهلكات",
      "Autres": "أخرى",
      "Smartphone": "هاتف ذكي",
      "Casque audio": "سماعات",
      "Chaussures": "أحذية",
      "Sac à dos": "حقيبة ظهر",
      "Montre": "ساعة",
      "Fournisseur X": "المورد X",
      "Fournisseur Y": "المورد Y",
      "Fournisseur Z": "المورد Z",
      "Fournisseur A": "المورد A",
      "Fournisseur B": "المورد B",
      "Achats": "المشتريات",
      "Stock": "المخزون",
      "Entrepôt": "المستودع",
      "Transport": "النقل",
      "Livraison": "التسليم",
      "12 450 commandes": "12 450 طلباً",
      "248 500 unités": "248 500 وحدة",
      "6 entrepôts": "6 مستودعات",
      "38 expéditions": "38 شحنة",
      "28 livraisons": "28 عملية تسليم",
      "Augmenter la commande du produit A123": "زيادة طلب المنتج A123",
      "+ 18 500 unités (risque de rupture dans 97 jours)": "+ 18 500 وحدة (خطر نفاد المخزون خلال 97 يوماً)",
      "Transfert de stock entre entrepôts": "نقل المخزون بين المستودعات",
      "Casablanca → Rabat (3 200 unités)": "الدار البيضاء ← الرباط (3 200 وحدة)",
      "Promotion recommandée": "عرض ترويجي مقترح",
      "Produit C789 (-15 % pour booster les ventes)": "المنتج C789 (‎-15%‎ لتعزيز المبيعات)",
      "Risque de rupture": "خطر نفاد المخزون",
      "DLC courte": "صلاحية قصيرة",
      "Retard fournisseur": "تأخر المورد",
      "Livraison en cours": "تسليم جارٍ",
      "Nouvelle commande client": "طلب زبون جديد",
      "Vérifier la commande #PO-4587": "التحقق من الطلب #PO-4587",
      "Confirmer la livraison #LIV-7842": "تأكيد التسليم #LIV-7842",
      "Analyser la performance fournisseur X": "تحليل أداء المورد X",
      "Mettre à jour les prévisions de la demande": "تحديث توقعات الطلب",
      "Générer le rapport hebdomadaire": "إنشاء التقرير الأسبوعي",
      "En cours": "جارية",
      "En transit": "في الطريق",
      "Préparation": "قيد التحضير",
      "Casablanca → Tanger": "الدار البيضاء ← طنجة",
      "Casablanca → Rabat": "الدار البيضاء ← الرباط",
      "Agadir → Marrakech": "أكادير ← مراكش",
      "Tanger → Paris": "طنجة ← باريس",
      "Fès → Lyon": "فاس ← ليون",
      "Mai": "ماي",
    },
  },
};

// Server-sent strings of the other pages (i18n/pagesData.js) share this lookup.
for (const code of ["fr", "en", "ar"]) {
  dashboardDict[code].data = { ...pagesData[code], ...dashboardDict[code].data };
}

// Sentences built server-side with interpolated numbers: [regex, builder].
const patterns = {
  en: [
    [/^Aucune prévision antérieure évaluée pour le moment : la fiabilité du moteur ne peut pas encore être mesurée\.$/,
      () => "No earlier forecast has been evaluated yet: the engine's reliability cannot be measured yet."],
    [/^Sur (\d+) prévision\(s\) évaluée\(s\), l'écart moyen absolu par rapport à la réalité est de ([\d.]+)% \(MAPE\), (.+)\.$/,
      (n, mape, trend) => `Over ${n} evaluated forecast(s), the mean absolute gap to reality is ${mape}% (MAPE), ${trendEn(trend)}.`],
  ],
  ar: [
    [/^Aucune prévision antérieure évaluée pour le moment : la fiabilité du moteur ne peut pas encore être mesurée\.$/,
      () => "لم يتم تقييم أي توقع سابق بعد: لا يمكن قياس موثوقية المحرك حالياً."],
    [/^Sur (\d+) prévision\(s\) évaluée\(s\), l'écart moyen absolu par rapport à la réalité est de ([\d.]+)% \(MAPE\), (.+)\.$/,
      (n, mape, trend) => `على ${n} توقع(ات) تم تقييمها، متوسط الفارق المطلق عن الواقع هو ${mape}% (MAPE)، ${trendAr(trend)}.`],
  ],
};

function trendEn(s) {
  let m;
  if (s === "sans tendance marquée à sur- ou sous-estimer") return "with no marked tendency to over- or under-estimate";
  if ((m = s.match(/sous-estimer la demande de ([\d.]+) points/))) return `with a tendency to under-estimate demand by ${m[1]} points on average`;
  if ((m = s.match(/surestimer la demande de ([\d.]+) points/))) return `with a tendency to over-estimate demand by ${m[1]} points on average`;
  return s;
}

function trendAr(s) {
  let m;
  if (s === "sans tendance marquée à sur- ou sous-estimer") return "دون ميل واضح إلى المبالغة أو التقليل في التقدير";
  if ((m = s.match(/sous-estimer la demande de ([\d.]+) points/))) return `مع ميل إلى التقليل من تقدير الطلب بمقدار ${m[1]} نقطة في المتوسط`;
  if ((m = s.match(/surestimer la demande de ([\d.]+) points/))) return `مع ميل إلى المبالغة في تقدير الطلب بمقدار ${m[1]} نقطة في المتوسط`;
  return s;
}

/** Translate a data string, falling back to the original text. */
export const tr = (t, text) => {
  const direct = t.data?.[text];
  if (direct !== undefined) return direct;
  if (typeof text !== "string") return text;
  for (const [re, build] of t.patterns ?? []) {
    const m = text.match(re);
    if (m) return localizeCurrency(t, build(...m.slice(1)));
  }
  return text;
};

// "2 619 DH" embedded in a translated sentence → local currency symbol.
function localizeCurrency(t, s) {
  return t.currency ? s.replace(/(\d)\s?DH\b/g, `$1 ${t.currency}`) : s;
}

// Analyses page insights (AnalyticsController::build*Insight).
patterns.en.push(
  [/^(.+) : (-?\d+)% du chiffre d'affaires$/, (z, p) => `${z}: ${p}% of revenue`],
  [/^(.+) : (-?\d+)% sur la période$/, (z, p) => `${z}: ${p}% over the period`],
  [/^(.+) : \+(\d+)% sur la période$/, (z, p) => `${z}: +${p}% over the period`],
  [/^(.+) : potentiel sous-exploité$/, (z) => `${z}: under-used potential`],
  [/^(.+) : (\d+) client\(s\) à relancer$/, (z, n) => `${z}: ${n} customer(s) to follow up`],
  [/^Chiffre d'affaires en recul, (\d+) client\(s\) actif\(s\) sur la zone\.$/, (n) => `Revenue declining, ${n} active customer(s) in the zone.`],
  [/^(\d+) client\(s\) actif\(s\), panier moyen (.+)\. Zone à prioriser dans les tournées\.$/, (n, b) => `${n} active customer(s), average basket ${b}. Zone to prioritise in delivery rounds.`],
  [/^(\d+) client\(s\) actif\(s\), panier moyen (.+) — en retrait par rapport à la moyenne de la société\.$/, (n, b) => `${n} active customer(s), average basket ${b} — below the company average.`],
  [/^Volume estimé non renouvelé : (.+)\.$/, (v) => `Estimated volume not renewed: ${v}.`],
  [/^(\d+)% du chiffre d'affaires total\.$/, (p) => `${p}% of total revenue.`],
);
patterns.ar.push(
  [/^(.+) : (-?\d+)% du chiffre d'affaires$/, (z, p) => `${z} : ${p}% من رقم المعاملات`],
  [/^(.+) : (-?\d+)% sur la période$/, (z, p) => `${z} : ${p}% خلال الفترة`],
  [/^(.+) : \+(\d+)% sur la période$/, (z, p) => `${z} : +${p}% خلال الفترة`],
  [/^(.+) : potentiel sous-exploité$/, (z) => `${z} : إمكانات غير مستغلة`],
  [/^(.+) : (\d+) client\(s\) à relancer$/, (z, n) => `${z} : ${n} زبون(زبناء) يجب التواصل معهم`],
  [/^Chiffre d'affaires en recul, (\d+) client\(s\) actif\(s\) sur la zone\.$/, (n) => `رقم المعاملات في تراجع، ${n} زبون(زبناء) نشط(ون) في المنطقة.`],
  [/^(\d+) client\(s\) actif\(s\), panier moyen (.+)\. Zone à prioriser dans les tournées\.$/, (n, b) => `${n} زبون(زبناء) نشط(ون)، متوسط السلة ${b}. منطقة ذات أولوية في الجولات.`],
  [/^(\d+) client\(s\) actif\(s\), panier moyen (.+) — en retrait par rapport à la moyenne de la société\.$/, (n, b) => `${n} زبون(زبناء) نشط(ون)، متوسط السلة ${b} — أقل من متوسط الشركة.`],
  [/^Volume estimé non renouvelé : (.+)\.$/, (v) => `الحجم المقدر غير المتجدد : ${v}.`],
  [/^(\d+)% du chiffre d'affaires total\.$/, (p) => `${p}% من إجمالي رقم المعاملات.`],
);

// Amounts formatted server-side ("1 000 DH", "12,5 k DH") → local currency symbol.
patterns.en.push([/^(.*\d.*?)\s*DH$/, (amount) => `${amount} MAD`]);
patterns.ar.push([/^(.*\d.*?)\s*DH$/, (amount) => `${amount} د.م.`]);

dashboardDict.en.patterns = patterns.en;
dashboardDict.ar.patterns = patterns.ar;
dashboardDict.en.currency = "MAD";
dashboardDict.ar.currency = "د.م.";
