<?php

// Prix mensuel de chaque plan, en DH — lu par App\Enums\Plan::prixMensuelDh(),
// seule source utilisée par App\Services\Roi\RoiSummaryService pour calculer
// le ROI de la plateforme (business plan §15).
//
// À CONFIRMER — valeurs provisoires posées pour que la fonctionnalité ROI
// soit démontrable de bout en bout ; à remplacer par les prix réels avant
// toute mise en production.
return [
    'prix_mensuel_dh' => [
        'essential' => 490.0,
        'business' => 990.0,
        'advanced' => 1990.0,
    ],
];
