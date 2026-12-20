<?php

declare(strict_types=1);

namespace App\Importer\Dto;

use App\Enum\TitleType;

final readonly class MetadataQuery
{
    public function __construct(
        public ?string $imdbId = null,
        public ?string $tmdbId = null,
        public ?string $name = null,
        public ?int $year = null,
        public ?string $locale = null,
        public TitleType $type = TitleType::Movie,
    ) {
    }
}
