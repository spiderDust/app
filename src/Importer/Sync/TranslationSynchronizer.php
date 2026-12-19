<?php

declare(strict_types=1);

namespace App\Importer\Sync;

use App\Entity\Title;
use App\Entity\TitleTranslation;
use App\Importer\Dto\TitleData;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TranslationSynchronizer
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function sync(Title $title, TitleData $data): void
    {
        $locale = $data->locale();
        if ('en' === $locale) {
            return;
        }

        $translation = null;
        foreach ($title->getTitleTranslations() as $existing) {
            if ($existing->getLocale() === $locale) {
                $translation = $existing;
                break;
            }
        }

        if (null === $translation) {
            $translation = new TitleTranslation()
                ->setTitle($title)
                ->setLocale($locale);
            $this->entityManager->persist($translation);
        }

        $translation
            ->setName($data->name)
            ->setOverview($data->overview);
    }
}
