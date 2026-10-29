<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMINISTRATOR = 'ADMINISTRATOR';
    case LOGISTICS_OPERATOR = 'LOGISTICS_OPERATOR';
    case CUSTOMER = 'CUSTOMER';
}
