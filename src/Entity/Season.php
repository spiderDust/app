<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Repository\SeasonRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new GetCollection(normalizationContext: ['groups' => [ApiGroups::SEASON_READ]]),
        new Get(normalizationContext: ['groups' => [ApiGroups::SEASON_READ]]),
    ],
    openapi: new OpenApiOperation(tags: ['Season']),
)]
#[ORM\Entity(repositoryClass: SeasonRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_SEASON_TITLE_NUMBER', fields: ['title', 'seasonNumber'])]
class Season
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\Column]
    private ?int $seasonNumber = null;

    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $overview = null;

    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $airDate = null;

    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $posterPath = null;

    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\ManyToOne(inversedBy: 'seasons')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Title $title = null;

    /**
     * @var Collection<int, Episode>
     */
    #[Groups([ApiGroups::SEASON_READ])]
    #[ORM\OneToMany(targetEntity: Episode::class, mappedBy: 'season')]
    private Collection $episodes;

    public function __construct()
    {
        $this->episodes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSeasonNumber(): ?int
    {
        return $this->seasonNumber;
    }

    public function setSeasonNumber(int $seasonNumber): static
    {
        $this->seasonNumber = $seasonNumber;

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

    public function getAirDate(): ?\DateTimeImmutable
    {
        return $this->airDate;
    }

    public function setAirDate(?\DateTimeImmutable $airDate): static
    {
        $this->airDate = $airDate;

        return $this;
    }

    public function getPosterPath(): ?string
    {
        return $this->posterPath;
    }

    public function setPosterPath(?string $posterPath): static
    {
        $this->posterPath = $posterPath;

        return $this;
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

    /**
     * @return Collection<int, Episode>
     */
    public function getEpisodes(): Collection
    {
        return $this->episodes;
    }

    public function addEpisode(Episode $episode): static
    {
        if (!$this->episodes->contains($episode)) {
            $this->episodes->add($episode);
            $episode->setSeason($this);
        }

        return $this;
    }

    public function removeEpisode(Episode $episode): static
    {
        if ($this->episodes->removeElement($episode)) {
            // set the owning side to null (unless already changed)
            if ($episode->getSeason() === $this) {
                $episode->setSeason(null);
            }
        }

        return $this;
    }
}
