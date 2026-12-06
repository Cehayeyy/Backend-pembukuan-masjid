<?php

namespace App\Enums;

enum JournalType: string
{
    case Auto = 'auto';
    case Manual = 'manual';
    case Adjustment = 'adjustment';
    case Closing = 'closing';
    case Reversing = 'reversing';
}
