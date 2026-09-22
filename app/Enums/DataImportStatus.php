<?php

namespace App\Enums;

enum DataImportStatus: string
{
    case EnAttente = 'en_attente';
    case EnCours = 'en_cours';
    case Termine = 'termine';
    case Echec = 'echec';
}
