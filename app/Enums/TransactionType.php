<?php

namespace App\Enums;

enum TransactionType: string
{
    case Receipt = 'receipt';
    case Payment = 'payment';
    case Transfer = 'transfer';
}
