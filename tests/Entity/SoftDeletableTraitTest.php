<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Title;
use PHPUnit\Framework\TestCase;

class SoftDeletableTraitTest extends TestCase
{
    public function testTitleStartsNotDeleted(): void
    {
        $title = new Title();

        self::assertFalse($title->isDeleted());
        self::assertNull($title->getDeletedAt());
    }

    public function testSoftDeleteSetsDeletedAt(): void
    {
        $title = new Title();
        $title->softDelete();

        self::assertTrue($title->isDeleted());
        self::assertNotNull($title->getDeletedAt());
    }

    public function testDeletedAtCanBeCleared(): void
    {
        $title = new Title();
        $title->softDelete()->setDeletedAt(null);

        self::assertFalse($title->isDeleted());
        self::assertNull($title->getDeletedAt());
    }
}
