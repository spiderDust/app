<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Title;
use App\Entity\TitleCollection;
use PHPUnit\Framework\TestCase;

class TitleCollectionTest extends TestCase
{
    public function testCollectionStoresItsFields(): void
    {
        $collection = new TitleCollection()
            ->setName('Back to the Future Trilogy')
            ->setSlug('back-to-the-future-trilogy');

        self::assertSame('Back to the Future Trilogy', $collection->getName());
        self::assertSame('back-to-the-future-trilogy', $collection->getSlug());
        self::assertCount(0, $collection->getTitles());
    }

    public function testAddingTitleUpdatesBothSides(): void
    {
        $collection = new TitleCollection()
            ->setName('Blade Runner')
            ->setSlug('blade-runner-collection');
        $title = new Title();

        $collection->addTitle($title);

        self::assertTrue($collection->getTitles()->contains($title));
        self::assertSame($collection, $title->getCollection());

        $collection->removeTitle($title);

        self::assertFalse($collection->getTitles()->contains($title));
        self::assertNull($title->getCollection());
    }
}
