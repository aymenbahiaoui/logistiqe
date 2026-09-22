<?php

namespace App\Enums;

enum MovementType: string
{
    case Entree = 'entree';
    case Sortie = 'sortie';
    case Ajustement = 'ajustement';
    case Transfert = 'transfert';
}
