<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Importer\Dto\MetadataQuery;
use App\Importer\Dto\TitleData;
use App\Importer\Provider\MetadataProviderInterface;
use App\Importer\Sync\CreditSynchronizer;
use App\Importer\Sync\SeasonSynchronizer;
use App\Importer\Sync\TitleUpserter;
use App\Importer\Sync\TranslationSynchronizer;
use App\Importer\Sync\VideoSynchronizer;
use App\Importer\TitleImporter;
use App\Message\ImportTitle;
use App\MessageHandler\ImportTitleHandler;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

#[Group('database')]
class ImportTitleHandlerTest extends KernelTestCase
{
    use CleansDatabase;

    public function testBuildsImdbQueryAndPassesProviderAndLocale(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);
        $captured = null;
        $handler = $this->createHandler($captured, 'omdb');

        $handler(new ImportTitle(
            identifier: 'tt0088763',
            provider: 'omdb',
            imdb: true,
            locale: 'fr',
        ));

        self::assertInstanceOf(MetadataQuery::class, $captured);
        self::assertSame('tt0088763', $captured->imdbId);
        self::assertNull($captured->name);
        self::assertSame('fr', $captured->locale);
    }

    public function testBuildsNameAndYearQuery(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);
        $captured = null;
        $handler = $this->createHandler($captured, 'tmdb');

        $handler(new ImportTitle(
            identifier: 'Back to the Future',
            provider: 'tmdb',
            year: 1985,
            locale: 'en',
        ));

        self::assertInstanceOf(MetadataQuery::class, $captured);
        self::assertNull($captured->imdbId);
        self::assertSame('Back to the Future', $captured->name);
        self::assertSame(1985, $captured->year);
        self::assertSame('en', $captured->locale);
    }

    private function createHandler(?MetadataQuery &$captured, string $providerName): ImportTitleHandler
    {
        $provider = new class($captured, $providerName) implements MetadataProviderInterface {
            public function __construct(
                private ?MetadataQuery &$captured,
                private readonly string $name,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function supports(MetadataQuery $query): bool
            {
                return true;
            }

            public function fetch(MetadataQuery $query): ?TitleData
            {
                $this->captured = $query;

                return null;
            }
        };

        $container = self::getContainer();
        $importer = new TitleImporter(
            [$provider],
            $container->get(TitleUpserter::class),
            $container->get(TranslationSynchronizer::class),
            $container->get(CreditSynchronizer::class),
            $container->get(VideoSynchronizer::class),
            $container->get(SeasonSynchronizer::class),
            $container->get(EntityManagerInterface::class),
            new ArrayAdapter(),
        );

        return new ImportTitleHandler($importer);
    }
}
