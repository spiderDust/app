<?php

declare(strict_types=1);

namespace App\Enum;

enum TitleType: int
{
    case Movie = 1;
    case Tv = 2;

    public static function fromName(string $name): ?self
    {
        return match (strtolower(trim($name))) {
            'movie' => self::Movie,
            'tv' => self::Tv,
            default => null,
        };
    }
}
