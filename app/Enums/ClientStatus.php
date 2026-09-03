<?php

namespace App\Enums;

enum ClientStatus: string
{
    case Active = 'actif';
    case Inactive = 'inactif';
}
