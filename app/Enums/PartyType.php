<?php

namespace App\Enums;

enum PartyType: string
{
    case Donor = 'donor';
    case Supplier = 'supplier';
    case Staff = 'staff';
}
