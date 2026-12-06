<?php

namespace App\Enums;

enum FundRestrictionType: string
{
    case Unrestricted = 'unrestricted';
    case Restricted = 'restricted';
}
