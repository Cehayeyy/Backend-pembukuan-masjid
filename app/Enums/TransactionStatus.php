<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Reversed = 'reversed';
}
