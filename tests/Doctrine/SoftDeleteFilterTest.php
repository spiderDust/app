<?php

declare(strict_types=1);

namespace App\Tests\Doctrine;

use App\Entity\Title;
use App\Enum\TitleType;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class SoftDeleteFilterTest extends KernelTestCase
{
    use CleansDatabase;

    public function testExcludesSoftDeletedTitlesByDefault(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $active = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $deleted = new Title()
            ->setType(TitleType::Movie)
            ->setName('Blade Runner')
            ->setSlug('blade-runner')
            ->setImdbId('tt0083658')
            ->softDelete();

        $em->persist($active);
        $em->persist($deleted);
        $em->flush();
        $em->clear();

        $visible = $em->getRepository(Title::class)->findAll();
        self::assertCount(1, $visible);
        self::assertSame('aliens', $visible[0]->getSlug());

        $em->getFilters()->disable('soft_delete');
        try {
            self::assertCount(2, $em->getRepository(Title::class)->findAll());
        } finally {
            $em->getFilters()->enable('soft_delete');
        }
    }
}
