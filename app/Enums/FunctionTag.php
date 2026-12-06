<?php

namespace App\Enums;

enum FunctionTag: string
{
    case Program = 'program';
    case AdminGeneral = 'admin_general';
    case Fundraising = 'fundraising';
    case None = 'none';
}
