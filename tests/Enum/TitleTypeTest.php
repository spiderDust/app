<?php

declare(strict_types=1);

namespace App\Tests\Enum;

use App\Enum\TitleType;
use PHPUnit\Framework\TestCase;

class TitleTypeTest extends TestCase
{
    public function testMovieValue(): void
    {
        self::assertSame(1, TitleType::Movie->value);
        self::assertSame('Movie', TitleType::Movie->name);
    }

    public function testMovieCanBeBuiltFromStoredValue(): void
    {
        self::assertSame(TitleType::Movie, TitleType::from(1));
    }

    public function testFromName(): void
    {
        self::assertSame(TitleType::Movie, TitleType::fromName('movie'));
        self::assertSame(TitleType::Tv, TitleType::fromName(' TV '));
        self::assertNull(TitleType::fromName('unknown'));
    }
}
