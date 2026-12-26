<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TitleTranslationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TitleTranslationRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_TITLE_TRANSLATION_LOCALE', fields: ['title', 'locale'])]
#[ORM\Index(name: 'idx_title_translation_search_vector', columns: ['search_vector'], flags: ['gin'])]
class TitleTranslation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8)]
    private ?string $locale = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $overview = null;

    #[ORM\Column(type: Types::TEXT, name: 'search_vector', nullable: true, insertable: false, updatable: false, options: ['columnDefinition' => 'tsvector'])]
    private ?string $searchVector = null;

    #[ORM\ManyToOne(inversedBy: 'titleTranslations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Title $title = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getOverview(): ?string
    {
        return $this->overview;
    }

    public function setOverview(?string $overview): static
    {
        $this->overview = $overview;

        return $this;
    }

    public function getSearchVector(): ?string
    {
        return $this->searchVector;
    }

    public function getTitle(): ?Title
    {
        return $this->title;
    }

    public function setTitle(?Title $title): static
    {
        $this->title = $title;

        return $this;
    }
}
