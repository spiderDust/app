<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Title;
use App\Enum\TitleType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class TitleValidationTest extends KernelTestCase
{
    public function testTitleWithoutLookupIdIsInvalid(): void
    {
        $violations = $this->validate($this->makeTitle());

        self::assertCount(1, $violations);
        self::assertSame('imdbId', $violations->get(0)->getPropertyPath());
    }

    public function testTitleWithImdbIdIsValid(): void
    {
        self::assertCount(0, $this->validate($this->makeTitle()->setImdbId('tt0088763')));
    }

    public function testTitleWithTmdbIdIsValid(): void
    {
        self::assertCount(0, $this->validate($this->makeTitle()->setTmdbId('10523')));
    }

    public function testTitleWithBothLookupIdsIsValid(): void
    {
        $title = $this->makeTitle()->setImdbId('tt0088763')->setTmdbId('10523');

        self::assertCount(0, $this->validate($title));
    }

    private function makeTitle(): Title
    {
        return new Title()
            ->setType(TitleType::Movie)
            ->setName('Back to the Future')
            ->setSlug('back-to-the-future');
    }

    private function validate(Title $title): \Symfony\Component\Validator\ConstraintViolationListInterface
    {
        return static::getContainer()->get(ValidatorInterface::class)->validate($title);
    }
}
