<?php

declare(strict_types=1);

namespace App\Enum;

enum TitleSort: string
{
    case ReleaseDate = 'release';
    case Name = 'name';
    case Recent = 'recent';

    public static function fromName(?string $name): self
    {
        if (null === $name) {
            return self::ReleaseDate;
        }

        return self::tryFrom(strtolower(trim($name))) ?? self::ReleaseDate;
    }
}
