<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Importer\Dto\MetadataQuery;
use App\Importer\TitleImporter;
use App\Message\ImportTitle;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class ImportTitleHandler
{
    public function __construct(private TitleImporter $importer)
    {
    }

    public function __invoke(ImportTitle $message): void
    {
        $query = $message->imdb
            ? new MetadataQuery(imdbId: $message->identifier, locale: $message->locale, type: $message->type)
            : new MetadataQuery(name: $message->identifier, year: $message->year, locale: $message->locale, type: $message->type);

        $this->importer->import($query, $message->provider);
    }
}
