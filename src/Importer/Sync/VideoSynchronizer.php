<?php

declare(strict_types=1);

namespace App\Importer\Sync;

use App\Entity\Title;
use App\Entity\TitleVideo;
use App\Importer\Dto\TitleData;
use Doctrine\ORM\EntityManagerInterface;

final readonly class VideoSynchronizer
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function sync(Title $title, TitleData $data): void
    {
        $repository = $this->entityManager->getRepository(TitleVideo::class);

        foreach ($data->videos as $videoData) {
            $video = $repository->findOneBy([
                'title' => $title,
                'url' => $videoData->url,
            ]);

            if (null === $video) {
                $video = new TitleVideo()
                    ->setTitle($title)
                    ->setUrl($videoData->url);
                $this->entityManager->persist($video);
            }

            $video
                ->setName($videoData->name)
                ->setType($videoData->type);
        }
    }
}
