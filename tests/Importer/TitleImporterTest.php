<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Cache\CacheKeys;
use App\Entity\Credit;
use App\Entity\TitleTranslation;
use App\Entity\TitleVideo;
use App\Enum\CreditCategory;
use App\Importer\Dto\CreditData;
use App\Importer\Dto\MetadataQuery;
use App\Importer\Dto\TitleData;
use App\Importer\Dto\VideoData;
use App\Importer\Provider\MetadataProviderInterface;
use App\Importer\Sync\CreditSynchronizer;
use App\Importer\Sync\SeasonSynchronizer;
use App\Importer\Sync\TitleUpserter;
use App\Importer\Sync\TranslationSynchronizer;
use App\Importer\Sync\VideoSynchronizer;
use App\Importer\TitleImporter;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Contracts\Cache\CacheInterface;

#[Group('database')]
class TitleImporterTest extends KernelTestCase
{
    use CleansDatabase;

    public function testSelectsProviderPersistsDataAndClearsCache(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $cache = new ArrayAdapter();

        foreach (CacheKeys::LOCALES as $locale) {
            $cache->get(CacheKeys::titleList($locale), static fn (): array => ['cached']);
        }

        $first = $this->stubProvider('omdb', true, null);
        $second = $this->stubProvider('tmdb', true, new TitleData(
            name: 'Aliens, le retour',
            provider: 'tmdb',
            tmdbId: '679',
            overview: 'Ripley retourne sur LV-426.',
            locale: 'fr',
            credits: [
                new CreditData(personName: 'Sigourney Weaver', category: CreditCategory::Cast, characterName: 'Ripley'),
            ],
            videos: [
                new VideoData(name: 'Trailer', url: 'https://www.youtube.com/watch?v=abc123', type: 'Trailer'),
            ],
        ));

        $importer = $this->createImporter([$first, $second], $cache);
        $title = $importer->import(new MetadataQuery(tmdbId: '679', locale: 'fr'));

        self::assertNotNull($title);
        self::assertSame('Aliens, le retour', $title->getName());
        self::assertCount(1, $em->getRepository(TitleTranslation::class)->findAll());
        self::assertCount(1, $em->getRepository(Credit::class)->findAll());
        self::assertCount(1, $em->getRepository(TitleVideo::class)->findAll());

        foreach (CacheKeys::LOCALES as $locale) {
            self::assertFalse($cache->getItem(CacheKeys::titleList($locale))->isHit());
        }
    }

    public function testHonorsProviderNameFilterAndReturnsNullWhenNothingMatches(): void
    {
        $em = $this->entityManager();
        $this->clearDatabase($em);
        $cache = new ArrayAdapter();

        $omdb = $this->stubProvider('omdb', true, new TitleData(name: 'OMDb Title', provider: 'omdb', imdbId: 'tt1'));
        $tmdb = $this->stubProvider('tmdb', true, new TitleData(name: 'TMDB Title', provider: 'tmdb', tmdbId: '2'));

        $importer = $this->createImporter([$omdb, $tmdb], $cache);

        $title = $importer->import(new MetadataQuery(tmdbId: '2'), 'tmdb');
        self::assertNotNull($title);
        self::assertSame('TMDB Title', $title->getName());

        self::assertNull($importer->import(new MetadataQuery(name: 'missing'), 'unknown'));
        self::assertNull($this->createImporter([$this->stubProvider('omdb', false, null)], $cache)->import(new MetadataQuery(tmdbId: '99')));
    }

    /** @param list<MetadataProviderInterface> $providers */
    private function createImporter(array $providers, CacheInterface $cache): TitleImporter
    {
        $container = self::getContainer();

        return new TitleImporter(
            $providers,
            $container->get(TitleUpserter::class),
            $container->get(TranslationSynchronizer::class),
            $container->get(CreditSynchronizer::class),
            $container->get(VideoSynchronizer::class),
            $container->get(SeasonSynchronizer::class),
            $container->get(EntityManagerInterface::class),
            $cache,
        );
    }

    private function stubProvider(string $name, bool $supports, ?TitleData $result): MetadataProviderInterface
    {
        return new readonly class($name, $supports, $result) implements MetadataProviderInterface {
            public function __construct(
                private string $name,
                private bool $supports,
                private ?TitleData $result,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function supports(MetadataQuery $query): bool
            {
                return $this->supports;
            }

            public function fetch(MetadataQuery $query): ?TitleData
            {
                return $this->result;
            }
        };
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
