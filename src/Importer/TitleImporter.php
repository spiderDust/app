<?php

declare(strict_types=1);

namespace App\Importer;

use App\Cache\CacheKeys;
use App\Entity\Title;
use App\Importer\Dto\MetadataQuery;
use App\Importer\Dto\TitleData;
use App\Importer\Provider\MetadataProviderInterface;
use App\Importer\Sync\CreditSynchronizer;
use App\Importer\Sync\SeasonSynchronizer;
use App\Importer\Sync\TitleUpserter;
use App\Importer\Sync\TranslationSynchronizer;
use App\Importer\Sync\VideoSynchronizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Cache\CacheInterface;

final readonly class TitleImporter
{
    /** @param iterable<MetadataProviderInterface> $providers */
    public function __construct(
        #[AutowireIterator('app.metadata_provider')]
        private iterable $providers,
        private TitleUpserter $upserter,
        private TranslationSynchronizer $translations,
        private CreditSynchronizer $credits,
        private VideoSynchronizer $videos,
        private SeasonSynchronizer $seasons,
        private EntityManagerInterface $entityManager,
        private CacheInterface $cache,
    ) {
    }

    public function import(MetadataQuery $query, ?string $providerName = null): ?Title
    {
        foreach ($this->providers as $provider) {
            if (null !== $providerName && $provider->getName() !== $providerName) {
                continue;
            }
            if (!$provider->supports($query)) {
                continue;
            }

            $data = $provider->fetch($query);
            if (null !== $data) {
                return $this->persist($data);
            }
        }

        return null;
    }

    private function persist(TitleData $data): Title
    {
        $title = $this->upserter->upsert($data);
        $this->translations->sync($title, $data);
        $this->credits->sync($title, $data);
        $this->videos->sync($title, $data);
        $this->seasons->sync($title, $data);

        $this->entityManager->flush();

        foreach (CacheKeys::LOCALES as $locale) {
            $this->cache->delete(CacheKeys::titleList($locale));
        }

        return $title;
    }
}
