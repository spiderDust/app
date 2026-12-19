<?php

declare(strict_types=1);

namespace App\Cache;

final class CacheKeys
{
    public const string TITLES = 'titles';
    public const array LOCALES = ['en', 'fr'];

    public static function titleList(string $locale): string
    {
        return self::TITLES.'_'.$locale;
    }
}
