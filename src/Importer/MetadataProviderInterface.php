<?php

declare(strict_types=1);

namespace App\Importer;

interface MetadataProviderInterface
{
    public function getName(): string;

    public function supports(MetadataQuery $query): bool;

    public function fetch(MetadataQuery $query): ?TitleData;
}
