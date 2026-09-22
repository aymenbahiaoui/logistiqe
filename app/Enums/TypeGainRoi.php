<?php

namespace App\Enums;

enum TypeGainRoi: string
{
    case VenteRecuperee = 'vente_recuperee';
    case PerteEvitee = 'perte_evitee';
    case ClientRecupere = 'client_recupere';
    case EconomieStock = 'economie_stock';
    case EconomieAchat = 'economie_achat';

    public function label(): string
    {
        return match ($this) {
            self::VenteRecuperee => 'Vente récupérée',
            self::PerteEvitee => 'Perte évitée',
            self::ClientRecupere => 'Client récupéré',
            self::EconomieStock => 'Économie de stock',
            self::EconomieAchat => 'Économie d\'achat',
        };
    }
}
