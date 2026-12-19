<?php

declare(strict_types=1);

namespace App\Enum;

enum CreditCategory: int
{
    case Cast = 1;
    case Crew = 2;
}
