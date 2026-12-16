<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Title;
use App\Enum\TitleType;
use PHPUnit\Framework\TestCase;

class TitleTest extends TestCase
{
    public function testMovieTitleStoresItsFields(): void
    {
        $title = new Title();
        $title
            ->setType(TitleType::Movie)
            ->setName('Back to the Future')
            ->setSlug('back-to-the-future')
            ->setOriginalName('Back to the Future')
            ->setOverview('A teenager travels back in time.')
            ->setReleaseDate(new \DateTimeImmutable('1985-07-03'))
            ->setRuntime(116)
            ->setImdbId('tt0088763')
            ->setTmdbId('10523')
            ->setExternalIds(['rt' => '11492', 'letterboxd' => 'back-to-the-future-1985']);

        self::assertSame(TitleType::Movie, $title->getType());
        self::assertSame('Back to the Future', $title->getName());
        self::assertSame('back-to-the-future', $title->getSlug());
        self::assertSame('Back to the Future', $title->getOriginalName());
        self::assertSame('A teenager travels back in time.', $title->getOverview());
        self::assertSame('1985-07-03', $title->getReleaseDate()?->format('Y-m-d'));
        self::assertSame(116, $title->getRuntime());
        self::assertSame('tt0088763', $title->getImdbId());
        self::assertSame('10523', $title->getTmdbId());
        self::assertSame(['rt' => '11492', 'letterboxd' => 'back-to-the-future-1985'], $title->getExternalIds());
    }

    public function testNewTitleHasNoValues(): void
    {
        $title = new Title();

        self::assertNull($title->getId());
        self::assertNull($title->getType());
        self::assertNull($title->getName());
        self::assertNull($title->getImdbId());
        self::assertNull($title->getTmdbId());
        self::assertNull($title->getExternalIds());
    }
}
