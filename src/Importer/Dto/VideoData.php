<?php

declare(strict_types=1);

namespace App\Importer\Dto;

final readonly class VideoData
{
    public function __construct(
        public string $name,
        public string $url,
        public string $type,
    ) {
    }
}
