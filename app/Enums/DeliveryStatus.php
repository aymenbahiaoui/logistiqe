<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Planifiee = 'planifiee';
    case EnCours = 'en_cours';
    case Livree = 'livree';
    case Annulee = 'annulee';
}
