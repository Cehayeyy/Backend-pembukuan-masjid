<?php

namespace App\Enums;

enum AccountGroupType: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case NetAsset = 'net_asset';
    case Revenue = 'revenue';
    case Expense = 'expense';

    /**
     * Determine the default normal balance for this account group.
     */
    public function defaultNormalBalance(): NormalBalance
    {
        return match ($this) {
            self::Asset, self::Expense => NormalBalance::Debit,
            self::Liability, self::NetAsset, self::Revenue => NormalBalance::Credit,
        };
    }
}
