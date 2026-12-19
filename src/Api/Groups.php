<?php

declare(strict_types=1);

namespace App\Api;

final class Groups
{
    // Title
    public const string TITLE_READ = 'title:read';
    public const string TITLE_WRITE = 'title:write';
    public const array TITLE_READ_CONTEXT = [
        self::TITLE_READ,
        self::GENRE_READ,
        self::TIMESTAMP_READ,
        self::SOFT_DELETE_READ,
        self::COLLECTION_READ,
    ];

    // Genre
    public const string GENRE_READ = 'genre:read';
    public const string GENRE_WRITE = 'genre:write';

    // TitleCollection
    public const string COLLECTION_READ = 'collection:read';
    public const string COLLECTION_WRITE = 'collection:write';

    // Season and Episode
    public const string SEASON_READ = 'season:read';
    public const string EPISODE_READ = 'episode:read';
    public const string VIDEO_READ = 'video:read';

    // People and credits
    public const string PERSON_READ = 'person:read';
    public const string CREDIT_READ = 'credit:read';

    // TimestampableTrait
    public const string TIMESTAMP_READ = 'timestamp:read';

    // SoftDeletableTrait
    public const string SOFT_DELETE_READ = 'softdelete:read';
}
