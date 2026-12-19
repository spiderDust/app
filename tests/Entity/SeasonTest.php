<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Episode;
use App\Entity\Season;
use App\Entity\Title;
use App\Entity\TitleVideo;
use PHPUnit\Framework\TestCase;

class SeasonTest extends TestCase
{
    public function testSeasonLinksTitleAndEpisodes(): void
    {
        $title = new Title()->setName('Aliens')->setSlug('aliens');
        $season = new Season()
            ->setTitle($title)
            ->setSeasonNumber(1)
            ->setName('Season 1');
        $episode = new Episode()
            ->setSeason($season)
            ->setEpisodeNumber(1)
            ->setName('Pilot');

        $season->addEpisode($episode);

        self::assertSame($title, $season->getTitle());
        self::assertSame(1, $season->getSeasonNumber());
        self::assertTrue($season->getEpisodes()->contains($episode));
        self::assertSame($season, $episode->getSeason());
    }

    public function testVideoKeepsRemoteUrl(): void
    {
        $title = new Title()->setName('Aliens')->setSlug('aliens');
        $video = new TitleVideo()
            ->setTitle($title)
            ->setName('Official trailer')
            ->setType('Trailer')
            ->setUrl('https://www.youtube.com/watch?v=abc');

        self::assertSame($title, $video->getTitle());
        self::assertSame('https://www.youtube.com/watch?v=abc', $video->getUrl());
    }
}
