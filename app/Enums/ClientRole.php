<?php

namespace App\Enums;

enum ClientRole: string
{
    case Merchant = 'merchant';
    case Admin = 'admin';
}
