<?php

declare(strict_types=1);

namespace App\Message;

use App\Enum\TitleType;

final readonly class ImportTitle
{
    public function __construct(
        public string $identifier,
        public ?string $provider = null,
        public ?int $year = null,
        public bool $imdb = false,
        public ?string $locale = null,
        public TitleType $type = TitleType::Movie,
    ) {
    }
}
