<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Entity\Title;
use App\Entity\TitleTranslation;
use App\Enum\TitleType;
use App\Importer\Dto\TitleData;
use App\Importer\Sync\TranslationSynchronizer;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class TranslationSynchronizerTest extends KernelTestCase
{
    use CleansDatabase;

    public function testSkipsEnglishLocale(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $title = $this->createTitle($em);
        $synchronizer = self::getContainer()->get(TranslationSynchronizer::class);

        $synchronizer->sync($title, new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            overview: 'English overview.',
            locale: 'en',
        ));
        $em->flush();

        self::assertCount(0, $em->getRepository(TitleTranslation::class)->findAll());
    }

    public function testCreatesAndUpdatesTranslationForLocale(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $title = $this->createTitle($em);
        $synchronizer = self::getContainer()->get(TranslationSynchronizer::class);

        $synchronizer->sync($title, new TitleData(
            name: 'Aliens, le retour',
            provider: 'tmdb',
            overview: 'Premier resume.',
            locale: 'fr',
        ));
        $em->flush();
        $em->refresh($title);

        $synchronizer->sync($title, new TitleData(
            name: 'Aliens, le retour',
            provider: 'tmdb',
            overview: 'Resume mis a jour.',
            locale: 'fr',
        ));
        $em->flush();

        $translations = $em->getRepository(TitleTranslation::class)->findAll();
        self::assertCount(1, $translations);
        self::assertSame('fr', $translations[0]->getLocale());
        self::assertSame('Aliens, le retour', $translations[0]->getName());
        self::assertSame('Resume mis a jour.', $translations[0]->getOverview());
    }

    private function createTitle(EntityManagerInterface $em): Title
    {
        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $em->persist($title);
        $em->flush();

        return $title;
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
