<?php

namespace App\Enums;

enum AlertStatus: string
{
    case Ouverte = 'ouverte';
    case Traitee = 'traitee';
    case Ignoree = 'ignoree';
}
