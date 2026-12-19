<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Importer\Dto\MetadataQuery;
use App\Importer\Provider\OmdbProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class OmdbProviderTest extends TestCase
{
    public function testFetchMapsOmdbResponse(): void
    {
        $body = json_encode([
            'Title' => 'Back to the Future',
            'Year' => '1985',
            'Released' => '03 Jul 1985',
            'Genre' => 'Adventure, Sci-Fi',
            'Plot' => 'A teenager travels back in time.',
            'Runtime' => '116 min',
            'Poster' => 'https://example.com/poster.jpg',
            'imdbID' => 'tt0088763',
            'Response' => 'True',
        ], \JSON_THROW_ON_ERROR);
        $client = new MockHttpClient(new MockResponse($body));
        $provider = new OmdbProvider($client, new ArrayAdapter());

        $data = $provider->fetch(new MetadataQuery(imdbId: 'tt0088763'));

        self::assertNotNull($data);
        self::assertSame('omdb', $data->provider);
        self::assertSame('Back to the Future', $data->name);
        self::assertSame('tt0088763', $data->imdbId);
        self::assertSame('1985-07-03', $data->releaseDate?->format('Y-m-d'));
        self::assertSame(116, $data->runtime);
        self::assertSame(['Adventure', 'Sci-Fi'], $data->genres);
        self::assertSame('A teenager travels back in time.', $data->overview);
    }

    public function testFetchUsesCacheForRepeatedQuery(): void
    {
        $body = json_encode([
            'Title' => 'Blade Runner',
            'imdbID' => 'tt0083658',
            'Response' => 'True',
        ], \JSON_THROW_ON_ERROR);
        $client = new MockHttpClient(new MockResponse($body));
        $provider = new OmdbProvider($client, new ArrayAdapter());
        $query = new MetadataQuery(imdbId: 'tt0083658');

        $provider->fetch($query);
        $provider->fetch($query);

        self::assertSame(1, $client->getRequestsCount());
    }

    public function testMissingTitleReturnsNull(): void
    {
        $body = json_encode(['Response' => 'False', 'Error' => 'Movie not found!'], \JSON_THROW_ON_ERROR);
        $provider = new OmdbProvider(new MockHttpClient(new MockResponse($body)), new ArrayAdapter());

        self::assertNull($provider->fetch(new MetadataQuery(name: 'not a movie')));
    }

    public function testEmptyQueryIsNotSupported(): void
    {
        $provider = new OmdbProvider(new MockHttpClient(), new ArrayAdapter());

        self::assertFalse($provider->supports(new MetadataQuery()));
        self::assertNull($provider->fetch(new MetadataQuery()));
    }
}
