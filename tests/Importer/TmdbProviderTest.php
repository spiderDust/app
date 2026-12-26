<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Enum\CreditCategory;
use App\Enum\CreditJob;
use App\Enum\TitleType;
use App\Importer\Dto\MetadataQuery;
use App\Importer\Provider\TmdbProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class TmdbProviderTest extends TestCase
{
    public function testFetchByIdMapsTmdbResponse(): void
    {
        $cast = [];
        for ($i = 1; $i <= 25; ++$i) {
            $cast[] = ['id' => $i, 'name' => 'Actor '.$i, 'character' => 'Role '.$i, 'order' => $i];
        }
        $crew = [];
        for ($i = 1; $i <= 15; ++$i) {
            $crew[] = ['id' => 100 + $i, 'name' => 'Crew '.$i, 'job' => 'Director'];
        }
        $body = json_encode([
            'id' => 348,
            'title' => 'Aliens',
            'imdb_id' => 'tt0090605',
            'release_date' => '1986-07-18',
            'runtime' => 137,
            'overview' => 'Ellen Ripley returns to LV-426.',
            'original_title' => 'Aliens',
            'poster_path' => '/poster.jpg',
            'backdrop_path' => '/backdrop.jpg',
            'genres' => [['name' => 'Action'], ['name' => 'Sci-Fi']],
            'credits' => ['cast' => $cast, 'crew' => $crew],
            'videos' => [
                'results' => [
                    ['name' => 'Official Trailer', 'site' => 'YouTube', 'key' => 'abc123', 'type' => 'Trailer'],
                    ['name' => 'Vimeo Clip', 'site' => 'Vimeo', 'key' => '98765', 'type' => 'Clip'],
                    ['name' => 'Unsupported', 'site' => 'Other', 'key' => 'xyz', 'type' => 'Teaser'],
                ],
            ],
        ], \JSON_THROW_ON_ERROR);
        $client = new MockHttpClient(new MockResponse($body));
        $provider = new TmdbProvider($client, new ArrayAdapter());

        $data = $provider->fetch(new MetadataQuery(tmdbId: '348'));

        self::assertNotNull($data);
        self::assertSame('tmdb', $data->provider);
        self::assertSame('Aliens', $data->name);
        self::assertSame('348', $data->tmdbId);
        self::assertSame('tt0090605', $data->imdbId);
        self::assertSame('1986-07-18', $data->releaseDate?->format('Y-m-d'));
        self::assertSame(137, $data->runtime);
        self::assertSame(['Action', 'Sci-Fi'], $data->genres);
        self::assertSame('https://image.tmdb.org/t/p/w500/poster.jpg', $data->posterPath);
        self::assertSame('https://image.tmdb.org/t/p/w1280/backdrop.jpg', $data->backdropPath);
        self::assertSame('Aliens', $data->originalName);
        self::assertCount(32, $data->credits);
        self::assertSame(CreditCategory::Cast, $data->credits[0]->category);
        self::assertSame('Role 1', $data->credits[0]->characterName);
        self::assertSame(CreditJob::Director, $data->credits[20]->job);
        self::assertSame(CreditCategory::Crew, $data->credits[20]->category);
        self::assertCount(2, $data->videos);
        self::assertSame('Official Trailer', $data->videos[0]->name);
        self::assertSame('https://www.youtube.com/watch?v=abc123', $data->videos[0]->url);
        self::assertSame('Trailer', $data->videos[0]->type);
        self::assertSame('https://vimeo.com/98765', $data->videos[1]->url);
    }

    public function testFetchUsesFrenchLanguage(): void
    {
        $body = json_encode([
            'id' => 348,
            'title' => 'Aliens, le retour',
            'original_title' => 'Aliens',
            'overview' => 'Ripley retourne sur LV-426.',
            'genres' => [['name' => 'Action']],
        ], \JSON_THROW_ON_ERROR);
        $seen = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$seen, $body): MockResponse {
            $seen[] = $options;

            return new MockResponse($body);
        });
        $provider = new TmdbProvider($client, new ArrayAdapter());

        $data = $provider->fetch(new MetadataQuery(tmdbId: '348', locale: 'fr'));

        self::assertNotNull($data);
        self::assertSame('fr', $data->locale);
        self::assertSame('Aliens, le retour', $data->name);
        self::assertIsArray($seen[0]['query']);
        self::assertSame('fr-FR', $seen[0]['query']['language'] ?? null);
    }

    public function testFetchByNameUsesFirstSearchResult(): void
    {
        $search = json_encode([
            'results' => [['id' => 10523]],
        ], \JSON_THROW_ON_ERROR);
        $details = json_encode([
            'id' => 10523,
            'title' => 'Back to the Future',
            'release_date' => '1985-07-03',
            'genres' => [['name' => 'Adventure']],
        ], \JSON_THROW_ON_ERROR);
        $client = new MockHttpClient([
            new MockResponse($search),
            new MockResponse($details),
        ]);
        $provider = new TmdbProvider($client, new ArrayAdapter());

        $data = $provider->fetch(new MetadataQuery(name: 'Back to the Future', year: 1985));

        self::assertNotNull($data);
        self::assertSame('Back to the Future', $data->name);
        self::assertSame('10523', $data->tmdbId);
        self::assertSame(['Adventure'], $data->genres);
    }

    public function testEmptySearchReturnsNull(): void
    {
        $body = json_encode(['results' => []], \JSON_THROW_ON_ERROR);
        $provider = new TmdbProvider(new MockHttpClient(new MockResponse($body)), new ArrayAdapter());

        self::assertNull($provider->fetch(new MetadataQuery(name: 'not a movie')));
    }

    public function testFetchByImdbIdUsesFindEndpoint(): void
    {
        $find = json_encode([
            'movie_results' => [['id' => 679]],
        ], \JSON_THROW_ON_ERROR);
        $details = json_encode([
            'id' => 679,
            'title' => 'Aliens',
            'imdb_id' => 'tt0090605',
            'genres' => [['name' => 'Action']],
        ], \JSON_THROW_ON_ERROR);
        $requests = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests, $find, $details): MockResponse {
            $requests[] = ['url' => $url, 'query' => $options['query'] ?? []];

            return new MockResponse(1 === \count($requests) ? $find : $details);
        });
        $provider = new TmdbProvider($client, new ArrayAdapter());

        $data = $provider->fetch(new MetadataQuery(imdbId: 'tt0090605', locale: 'en'));

        self::assertNotNull($data);
        self::assertSame('679', $data->tmdbId);
        self::assertSame('tt0090605', $data->imdbId);
        self::assertStringContainsString('find/tt0090605', $requests[0]['url']);
        self::assertIsArray($requests[0]);
        self::assertIsArray($requests[0]['query']);
        self::assertSame('imdb_id', $requests[0]['query']['external_source'] ?? null);
    }

    public function testFetchByImdbIdReturnsNullWhenNoMovieResult(): void
    {
        $body = json_encode(['movie_results' => []], \JSON_THROW_ON_ERROR);
        $provider = new TmdbProvider(new MockHttpClient(new MockResponse($body)), new ArrayAdapter());

        self::assertNull($provider->fetch(new MetadataQuery(imdbId: 'tt9999999')));
    }

    public function testFetchTvMapsShowSeasonsAndEpisodes(): void
    {
        $show = json_encode([
            'id' => 1920,
            'name' => 'Twin Peaks',
            'original_name' => 'Twin Peaks',
            'first_air_date' => '1990-04-08',
            'last_air_date' => '1991-06-10',
            'overview' => 'An eccentric FBI agent investigates a murder.',
            'poster_path' => '/tp.jpg',
            'external_ids' => ['imdb_id' => 'tt0098936'],
            'genres' => [['name' => 'Mystery']],
            'seasons' => [
                ['season_number' => 0],
                ['season_number' => 1],
            ],
        ], \JSON_THROW_ON_ERROR);
        $season1 = json_encode([
            'season_number' => 1,
            'name' => 'Season 1',
            'air_date' => '1990-04-08',
            'poster_path' => '/s1.jpg',
            'episodes' => [
                [
                    'episode_number' => 1,
                    'name' => 'Pilot',
                    'overview' => 'The body of Laura Palmer is found.',
                    'air_date' => '1990-04-08',
                    'runtime' => 94,
                    'still_path' => '/ep1.jpg',
                ],
            ],
        ], \JSON_THROW_ON_ERROR);

        $client = new MockHttpClient([
            new MockResponse($show),
            new MockResponse($season1),
        ]);
        $provider = new TmdbProvider($client, new ArrayAdapter());

        $data = $provider->fetch(new MetadataQuery(tmdbId: '1920', type: TitleType::Tv));

        self::assertNotNull($data);
        self::assertSame(TitleType::Tv, $data->type);
        self::assertSame('Twin Peaks', $data->name);
        self::assertSame('tt0098936', $data->imdbId);
        self::assertSame('1990-04-08', $data->firstAirDate?->format('Y-m-d'));
        self::assertSame('1991-06-10', $data->lastAirDate?->format('Y-m-d'));
        self::assertCount(1, $data->seasons);
        self::assertSame('Season 1', $data->seasons[0]->name);
        self::assertCount(1, $data->seasons[0]->episodes);
        self::assertSame('Pilot', $data->seasons[0]->episodes[0]->name);
        self::assertSame(94, $data->seasons[0]->episodes[0]->runtime);
        self::assertSame('https://image.tmdb.org/t/p/w500/ep1.jpg', $data->seasons[0]->episodes[0]->stillPath);
    }
}
