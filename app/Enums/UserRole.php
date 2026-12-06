<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case Ketua = 'ketua';
    case Pengawas = 'pengawas';
    case Pembaca = 'pembaca';
}
