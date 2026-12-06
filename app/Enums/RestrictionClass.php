<?php

namespace App\Enums;

enum RestrictionClass: string
{
    case Unrestricted = 'unrestricted';
    case Restricted = 'restricted';
    case FollowFund = 'follow_fund';
    case None = 'none';
}
