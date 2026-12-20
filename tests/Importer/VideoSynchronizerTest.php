<?php

declare(strict_types=1);

namespace App\Tests\Importer;

use App\Entity\Title;
use App\Entity\TitleVideo;
use App\Enum\TitleType;
use App\Importer\Dto\TitleData;
use App\Importer\Dto\VideoData;
use App\Importer\Sync\VideoSynchronizer;
use App\Tests\Support\CleansDatabase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
class VideoSynchronizerTest extends KernelTestCase
{
    use CleansDatabase;

    public function testCreatesAndUpdatesVideosWithoutDuplicates(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $this->clearDatabase($em);

        $title = new Title()
            ->setType(TitleType::Movie)
            ->setName('Aliens')
            ->setSlug('aliens')
            ->setImdbId('tt0090605');
        $em->persist($title);
        $em->flush();

        $synchronizer = self::getContainer()->get(VideoSynchronizer::class);
        $synchronizer->sync($title, new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            videos: [
                new VideoData(name: 'Trailer', url: 'https://www.youtube.com/watch?v=abc123', type: 'Trailer'),
            ],
        ));
        $em->flush();

        $synchronizer->sync($title, new TitleData(
            name: 'Aliens',
            provider: 'tmdb',
            videos: [
                new VideoData(name: 'Official Trailer', url: 'https://www.youtube.com/watch?v=abc123', type: 'Teaser'),
                new VideoData(name: 'Clip', url: 'https://vimeo.com/98765', type: 'Clip'),
            ],
        ));
        $em->flush();

        $videos = $em->getRepository(TitleVideo::class)->findAll();
        self::assertCount(2, $videos);

        $trailer = $em->getRepository(TitleVideo::class)->findOneBy(['url' => 'https://www.youtube.com/watch?v=abc123']);
        self::assertNotNull($trailer);
        self::assertSame('Official Trailer', $trailer->getName());
        self::assertSame('Teaser', $trailer->getType());
    }
}
