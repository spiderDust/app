<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Genre;
use App\Entity\Title;
use PHPUnit\Framework\TestCase;

class GenreTest extends TestCase
{
    public function testGenreStoresItsFields(): void
    {
        $genre = new Genre()
            ->setName('Sci-Fi')
            ->setSlug('sci-fi');

        self::assertSame('Sci-Fi', $genre->getName());
        self::assertSame('sci-fi', $genre->getSlug());
        self::assertCount(0, $genre->getTitles());
    }

    public function testAddingGenreUpdatesBothSides(): void
    {
        $genre = new Genre()
            ->setName('Adventure')
            ->setSlug('adventure');
        $title = new Title();

        $genre->addTitle($title);

        self::assertTrue($genre->getTitles()->contains($title));
        self::assertTrue($title->getGenres()->contains($genre));

        $genre->removeTitle($title);

        self::assertFalse($genre->getTitles()->contains($title));
        self::assertFalse($title->getGenres()->contains($genre));
    }
}
