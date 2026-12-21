<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Genre;
use App\Entity\Title;
use App\Enum\TitleType;
use App\Repository\GenreRepository;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class GenreRepositoryTest extends KernelTestCase
{
    use CleansDatabase;

    public function testFindWithTitlesExcludesEmptyGenres(): void
    {
        self::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $withTitle = new Genre()->setName('Action')->setSlug('action');
        $empty = new Genre()->setName('Horror')->setSlug('horror');
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Die Hard')
            ->setSlug('die-hard')
            ->setImdbId('tt0095016')
            ->addGenre($withTitle);

        $em->persist($withTitle);
        $em->persist($empty);
        $em->persist($title);
        $em->flush();

        $result = static::getContainer()->get(GenreRepository::class)->findWithTitles();

        self::assertCount(1, $result);
        self::assertSame('Action', $result[0]->getName());
    }
}
