<?php

namespace App\Enums;

enum StorageZoneType: string
{
    case Reception = 'reception';
    case Picking = 'picking';
    case Reserve = 'reserve';
    case Expedition = 'expedition';
}
