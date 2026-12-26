<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Cache\CacheKeys;
use App\Dto\TitleFilter;
use App\Entity\Genre;
use App\Entity\Title;
use App\Entity\TitleTranslation;
use App\Enum\TitleType;
use App\Repository\TitleRepository;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Contracts\Cache\CacheInterface;

#[Group('database')]
class TitleDiscoveryTest extends WebTestCase
{
    use CleansDatabase;

    public function testFiltersBySearchTypeGenreAndYear(): void
    {
        $client = static::createClient();
        $this->seedTitles();

        $client->request('GET', '/', ['q' => 'aliens']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Aliens');
        self::assertSelectorCount(1, '.movie-card');

        $client->request('GET', '/', ['type' => 'tv']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Twin Peaks');
        self::assertSelectorCount(1, '.movie-card');

        $client->request('GET', '/', ['genre' => 'sci-fi']);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '.movie-card');

        $client->request('GET', '/', ['year' => '1990']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Twin Peaks');
        self::assertSelectorCount(1, '.movie-card');
    }

    public function testSearchMatchesTranslatedTitleAndEmptyFormParamsReturnOk(): void
    {
        $client = static::createClient();
        $this->seedTitles();

        $client->request('GET', '/locale/fr');
        $client->request('GET', '/', ['q' => 'retour']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Aliens, le retour');
        self::assertSelectorCount(1, '.movie-card');

        $client->request('GET', '/', [
            'q' => '',
            'type' => '',
            'genre' => '',
            'year' => '',
            'sort' => 'release',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, '.movie-card');
    }

    public function testSortAndPaginationWithMultipleGenres(): void
    {
        self::bootKernel();
        $this->seedTitles();
        $repository = static::getContainer()->get(TitleRepository::class);

        $page1 = $repository->findPage(new TitleFilter(sort: 'name', page: '1'), 'en', 2);
        $page2 = $repository->findPage(new TitleFilter(sort: 'name', page: '2'), 'en', 2);

        self::assertSame(3, $page1->total);
        self::assertSame(2, $page1->pages);
        self::assertSame(1, $page1->page);
        self::assertSame(['Aliens', 'Blade Runner'], array_map(static fn ($item): string => $item->name, $page1->items));
        self::assertSame(['Twin Peaks'], array_map(static fn ($item): string => $item->name, $page2->items));
        self::assertSame(['Action', 'Sci-Fi'], $page1->items[0]->getGenres());
    }

    public function testNoMatchesShowsEmptyFilterState(): void
    {
        $client = static::createClient();
        $this->seedTitles();

        $client->request('GET', '/', ['q' => 'nonexistent-title']);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(0, '.movie-card');
        self::assertSelectorTextContains('body', 'No titles match your filters.');
    }

    public function testFullTextSearchMatchesPrefixesMultipleWordsAndOverview(): void
    {
        $client = static::createClient();
        $this->seedTitles();

        $client->request('GET', '/', ['q' => 'bla']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Blade Runner');
        self::assertSelectorCount(1, '.movie-card');

        $client->request('GET', '/', ['q' => 'blade run']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Blade Runner');
        self::assertSelectorCount(1, '.movie-card');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $bladeRunner = $em->getRepository(Title::class)->findOneBy(['slug' => 'blade-runner']);
        self::assertNotNull($bladeRunner);
        $bladeRunner->setOverview('A detective hunts replicants in Los Angeles.');
        $em->flush();

        $client->request('GET', '/', ['q' => 'replicants']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.movie-card', 'Blade Runner');
        self::assertSelectorCount(1, '.movie-card');
    }

    public function testSearchTreatsTsqueryOperatorsAsPlainWords(): void
    {
        $client = static::createClient();
        $this->seedTitles();

        foreach (['aliens & !', "'aliens':*", 'aliens | (foo)', '!!!'] as $term) {
            $client->request('GET', '/', ['q' => $term]);
            self::assertResponseIsSuccessful();
        }

        $client->request('GET', '/', ['q' => 'aliens & !']);
        self::assertSelectorCount(1, '.movie-card');
        self::assertSelectorTextContains('.movie-card', 'Aliens');

        $client->request('GET', '/', ['q' => '!!!']);
        self::assertSelectorCount(0, '.movie-card');
    }

    public function testSuggestEndpointReturnsLocalizedPrefixMatches(): void
    {
        $client = static::createClient();
        $this->seedTitles();

        $client->request('GET', '/search/suggest', ['q' => 'b']);
        self::assertResponseIsSuccessful();
        self::assertSame([], self::suggestions($client->getResponse()->getContent()));

        $client->request('GET', '/search/suggest', ['q' => 'bla']);
        self::assertResponseIsSuccessful();
        $suggestions = self::suggestions($client->getResponse()->getContent());
        self::assertCount(1, $suggestions);
        self::assertSame('Blade Runner', $suggestions[0]['name']);
        self::assertSame('1982', $suggestions[0]['year']);
        self::assertSame('/title/'.$suggestions[0]['id'], $suggestions[0]['url']);

        $client->request('GET', '/locale/fr');
        $client->request('GET', '/search/suggest', ['q' => 'retour']);
        self::assertResponseIsSuccessful();
        $suggestions = self::suggestions($client->getResponse()->getContent());
        self::assertCount(1, $suggestions);
        self::assertSame('Aliens, le retour', $suggestions[0]['name']);
    }

    /** @return list<array{id: int, name: string, year: ?string, url: string}> */
    private static function suggestions(string|false $content): array
    {
        /** @var list<array{id: int, name: string, year: ?string, url: string}> $data */
        $data = json_decode((string) $content, true, 512, \JSON_THROW_ON_ERROR);

        return $data;
    }

    private function seedTitles(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);
        $cache = static::getContainer()->get(CacheInterface::class);
        foreach (CacheKeys::LOCALES as $locale) {
            $cache->delete(CacheKeys::titleList($locale));
        }

        $action = new Genre()->setName('Action')->setSlug('action');
        $scifi = new Genre()->setName('Sci-Fi')->setSlug('sci-fi');
        $mystery = new Genre()->setName('Mystery')->setSlug('mystery');

        $aliens = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setReleaseDate(new \DateTimeImmutable('1986-07-18'))
            ->setImdbId('tt0090605')
            ->addGenre($action)
            ->addGenre($scifi);
        $aliensFr = new TitleTranslation()
            ->setTitle($aliens)
            ->setLocale('fr')
            ->setName('Aliens, le retour')
            ->setOverview('Ripley retourne sur LV-426.');

        $bladeRunner = new Title()
            ->setType(TitleType::Movie)
            ->setName('Blade Runner')
            ->setSlug('blade-runner')
            ->setReleaseDate(new \DateTimeImmutable('1982-06-25'))
            ->setImdbId('tt0083658')
            ->addGenre($scifi);

        $twinPeaks = new Title()
            ->setType(TitleType::Tv)
            ->setName('Twin Peaks')
            ->setSlug('twin-peaks')
            ->setFirstAirDate(new \DateTimeImmutable('1990-04-08'))
            ->setTmdbId('1920')
            ->addGenre($mystery);

        foreach ([$action, $scifi, $mystery, $aliens, $aliensFr, $bladeRunner, $twinPeaks] as $entity) {
            $em->persist($entity);
        }
        $em->flush();
    }
}
