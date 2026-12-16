<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Title;
use PHPUnit\Framework\TestCase;

class TimestampableTraitTest extends TestCase
{
    public function testPrePersistSetsBothTimestamps(): void
    {
        $title = new Title();
        $title->setTimestampsOnPersist();

        self::assertNotNull($title->getCreatedAt());
        self::assertSame($title->getCreatedAt(), $title->getUpdatedAt());
    }

    public function testPrePersistKeepsExplicitTimestamps(): void
    {
        $createdAt = new \DateTimeImmutable('1985-07-03 10:00:00');
        $updatedAt = new \DateTimeImmutable('1985-07-04 10:00:00');

        $title = new Title();
        $title->setCreatedAt($createdAt)->setUpdatedAt($updatedAt);
        $title->setTimestampsOnPersist();

        self::assertSame($createdAt, $title->getCreatedAt());
        self::assertSame($updatedAt, $title->getUpdatedAt());
    }

    public function testPreUpdateRefreshesOnlyUpdatedAt(): void
    {
        $createdAt = new \DateTimeImmutable('1985-07-03 10:00:00');

        $title = new Title();
        $title->setCreatedAt($createdAt)->setUpdatedAt($createdAt);
        $title->setUpdatedAtOnUpdate();

        self::assertSame($createdAt, $title->getCreatedAt());
        self::assertGreaterThan($createdAt, $title->getUpdatedAt());
    }
}
