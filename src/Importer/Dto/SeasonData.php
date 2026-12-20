<?php

declare(strict_types=1);

namespace App\Importer\Dto;

final readonly class SeasonData
{
    /** @param list<EpisodeData> $episodes */
    public function __construct(
        public int $seasonNumber,
        public string $name,
        public ?string $overview = null,
        public ?\DateTimeImmutable $airDate = null,
        public ?string $posterPath = null,
        public array $episodes = [],
    ) {
    }
}
