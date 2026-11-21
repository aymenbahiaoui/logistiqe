/**
 * Scripted conversation for the "Démo agent IA" page
 * (resources/js/Pages/AgentDemo.jsx, served by
 * App\Http\Controllers\AgentDemoController).
 *
 * Everything here is CANNED PRESENTATION CONTENT — invented references and
 * figures, never read from the company's data. That is why it lives in
 * resources/js/data/ next to dashboardData.js rather than in a Laravel
 * service: there is no business rule to compute, only a demo narrative. The
 * page states this explicitly with a "Démonstration" badge.
 *
 * Shape, per language:
 *   greeting   - the agent's opening message
 *   exchanges  - the suggested questions, each with the agent's reply
 *                (`answer` paragraph + optional `bullets` list)
 *   fallback   - reply used when the visitor types their own question
 */
export const agentDemoScript = {
  fr: {
    greeting:
      "Bonjour. Je surveille en continu vos stocks, vos achats et vos livraisons. Choisissez une question ci-dessous pour voir comment je raisonne.",
    exchanges: [
      {
        id: "ruptures",
        question: "Quelles références risquent la rupture cette semaine ?",
        answer:
          "J'ai croisé le stock disponible, les ventes des 30 derniers jours et les délais annoncés par vos fournisseurs. Trois références passent sous leur point de commande avant dimanche :",
        bullets: [
          "Huile d'olive 1 L — 4 jours de couverture, délai fournisseur 6 jours",
          "Farine T55 25 kg — 5 jours de couverture, ventes en hausse de 18 %",
          "Levure fraîche 500 g — 2 jours de couverture, produit périssable",
        ],
      },
      {
        id: "commande",
        question: "Que dois-je commander en priorité ?",
        answer:
          "Je regrouperais tout chez un seul fournisseur pour atteindre le franco de port. Ma proposition de commande :",
        bullets: [
          "120 unités d'huile d'olive 1 L — couvre 21 jours",
          "40 sacs de farine T55 — couvre 18 jours",
          "Total 14 200 DH, franco atteint, économie de 350 DH de transport",
        ],
      },
      {
        id: "surstock",
        question: "Où est-ce que j'immobilise de l'argent inutilement ?",
        answer:
          "Quatre références tournent trop lentement par rapport à leur niveau de stock. Elles immobilisent 62 000 DH :",
        bullets: [
          "Conserves de tomates 4/4 — 94 jours de couverture",
          "Sucre en morceaux 1 kg — 71 jours de couverture",
          "Je propose de suspendre leur réapprovisionnement pendant 6 semaines",
        ],
      },
      {
        id: "fournisseur",
        question: "Quel fournisseur me coûte le plus cher ?",
        answer:
          "En comparant délais annoncés et délais constatés sur 90 jours, un fournisseur se détache :",
        bullets: [
          "Délai annoncé 5 jours, délai réellement constaté 9,4 jours",
          "Ces retards ont déclenché 7 commandes urgentes ce trimestre",
          "Surcoût estimé : 8 900 DH, surtout en transport express",
        ],
      },
      {
        id: "livraisons",
        question: "Comment optimiser mes tournées de demain ?",
        answer:
          "Vous avez 14 livraisons prévues demain pour 2 véhicules. En regroupant par zone géographique :",
        bullets: [
          "Tournée nord : 8 arrêts, taux de remplissage 87 %",
          "Tournée sud : 6 arrêts, taux de remplissage 79 %",
          "48 km et environ 1 h 20 économisés par rapport à l'ordre actuel",
        ],
      },
    ],
    fallback:
      "Dans cette démonstration je ne réponds qu'aux questions proposées ci-dessous. Sur votre installation, l'agent travaille sur vos propres données de stock, d'achats et de livraisons.",
  },
  en: {
    greeting:
      "Hello. I continuously monitor your stock, purchasing and deliveries. Pick a question below to see how I reason.",
    exchanges: [
      {
        id: "ruptures",
        question: "Which products risk a stockout this week?",
        answer:
          "I cross-checked available stock, the last 30 days of sales and your suppliers' stated lead times. Three references fall below their reorder point before Sunday:",
        bullets: [
          "Olive oil 1 L — 4 days of cover, 6-day supplier lead time",
          "T55 flour 25 kg — 5 days of cover, sales up 18%",
          "Fresh yeast 500 g — 2 days of cover, perishable product",
        ],
      },
      {
        id: "commande",
        question: "What should I order first?",
        answer:
          "I would group everything with a single supplier to reach free-shipping threshold. My proposed order:",
        bullets: [
          "120 units of olive oil 1 L — covers 21 days",
          "40 bags of T55 flour — covers 18 days",
          "Total 14,200 DH, threshold reached, 350 DH of shipping saved",
        ],
      },
      {
        id: "surstock",
        question: "Where am I tying up cash needlessly?",
        answer:
          "Four references turn over too slowly for their stock level. They tie up 62,000 DH:",
        bullets: [
          "Tinned tomatoes 4/4 — 94 days of cover",
          "Sugar cubes 1 kg — 71 days of cover",
          "I suggest pausing their replenishment for 6 weeks",
        ],
      },
      {
        id: "fournisseur",
        question: "Which supplier costs me the most?",
        answer:
          "Comparing stated and actual lead times over 90 days, one supplier stands out:",
        bullets: [
          "Stated lead time 5 days, actual lead time 9.4 days",
          "Those delays triggered 7 urgent orders this quarter",
          "Estimated extra cost: 8,900 DH, mostly express shipping",
        ],
      },
      {
        id: "livraisons",
        question: "How can I optimise tomorrow's rounds?",
        answer:
          "You have 14 deliveries scheduled tomorrow across 2 vehicles. Grouping them by area:",
        bullets: [
          "Northern round: 8 stops, 87% load factor",
          "Southern round: 6 stops, 79% load factor",
          "48 km and roughly 1 h 20 saved versus the current order",
        ],
      },
    ],
    fallback:
      "In this demo I only answer the suggested questions below. On your own installation, the agent works on your real stock, purchasing and delivery data.",
  },
  ar: {
    greeting:
      "مرحبًا. أراقب مخزونك ومشترياتك وتسليماتك باستمرار. اختر سؤالًا من الأسفل لترى كيف أحلّل.",
    exchanges: [
      {
        id: "ruptures",
        question: "ما المنتجات المعرّضة لنفاد المخزون هذا الأسبوع؟",
        answer:
          "قارنت المخزون المتاح ومبيعات الثلاثين يومًا الأخيرة ومُهل الموردين المعلنة. ثلاث مواد تنزل تحت نقطة إعادة الطلب قبل الأحد:",
        bullets: [
          "زيت الزيتون 1 لتر — تغطية 4 أيام، مهلة المورد 6 أيام",
          "دقيق T55 بوزن 25 كغ — تغطية 5 أيام، المبيعات بزيادة 18%",
          "خميرة طازجة 500 غ — تغطية يومين، منتج قابل للتلف",
        ],
      },
      {
        id: "commande",
        question: "ما الذي يجب أن أطلبه أولًا؟",
        answer: "أقترح تجميع الطلب عند مورد واحد للوصول إلى حدّ الشحن المجاني. اقتراحي:",
        bullets: [
          "120 وحدة زيت زيتون 1 لتر — تغطية 21 يومًا",
          "40 كيس دقيق T55 — تغطية 18 يومًا",
          "المجموع 14200 درهم، مع توفير 350 درهمًا من النقل",
        ],
      },
      {
        id: "surstock",
        question: "أين أجمّد أموالي بلا داعٍ؟",
        answer: "أربع مواد دورانها بطيء جدًا مقارنة بمستوى مخزونها، وتجمّد 62000 درهم:",
        bullets: [
          "معلّبات الطماطم 4/4 — تغطية 94 يومًا",
          "سكر مكعّبات 1 كغ — تغطية 71 يومًا",
          "أقترح تعليق تزويدها لمدة 6 أسابيع",
        ],
      },
      {
        id: "fournisseur",
        question: "أي مورد يكلّفني أكثر؟",
        answer: "بمقارنة المهل المعلنة بالمهل الفعلية خلال 90 يومًا، يبرز مورد واحد:",
        bullets: [
          "المهلة المعلنة 5 أيام، والمهلة الفعلية 9.4 أيام",
          "هذه التأخيرات سبّبت 7 طلبات عاجلة هذا الربع",
          "التكلفة الإضافية المقدّرة: 8900 درهم، معظمها نقل سريع",
        ],
      },
      {
        id: "livraisons",
        question: "كيف أحسّن جولات الغد؟",
        answer: "لديك 14 تسليمًا غدًا على مركبتين. بتجميعها حسب المنطقة:",
        bullets: [
          "جولة الشمال: 8 توقفات، نسبة تحميل 87%",
          "جولة الجنوب: 6 توقفات، نسبة تحميل 79%",
          "توفير 48 كم وحوالي ساعة و20 دقيقة مقارنة بالترتيب الحالي",
        ],
      },
    ],
    fallback:
      "في هذا العرض التوضيحي أجيب فقط عن الأسئلة المقترحة أدناه. أما في تثبيتك الخاص، فيعمل الوكيل على بيانات مخزونك ومشترياتك وتسليماتك الحقيقية.",
  },
};
