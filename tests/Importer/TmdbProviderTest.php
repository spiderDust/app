<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Importer\MetadataQuery;
use App\Importer\TmdbProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class TmdbProviderTest extends TestCase
{
    public function testFetchByIdMapsTmdbResponse(): void
    {
        $body = json_encode([
            'id' => 348,
            'title' => 'Aliens',
            'imdb_id' => 'tt0090605',
            'release_date' => '1986-07-18',
            'runtime' => 137,
            'overview' => 'Ellen Ripley returns to LV-426.',
            'poster_path' => '/poster.jpg',
            'genres' => [['name' => 'Action'], ['name' => 'Sci-Fi']],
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
}
