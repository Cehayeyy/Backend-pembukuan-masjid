<?php

namespace App\Enums;

enum CashFlowCategory: string
{
    case Operating = 'operating';
    case Investing = 'investing';
    case Financing = 'financing';
    case None = 'none';
}
