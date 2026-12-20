<?php

declare(strict_types=1);

namespace App\Importer\Dto;

final readonly class EpisodeData
{
    public function __construct(
        public int $episodeNumber,
        public string $name,
        public ?string $overview = null,
        public ?\DateTimeImmutable $airDate = null,
        public ?int $runtime = null,
        public ?string $stillPath = null,
    ) {
    }
}
