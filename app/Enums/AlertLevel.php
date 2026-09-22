<?php

namespace App\Enums;

enum AlertLevel: string
{
    case Normal = 'normal';
    case Vigilance = 'vigilance';
    case ActionRequise = 'action_requise';
}
