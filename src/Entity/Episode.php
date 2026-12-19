<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Repository\EpisodeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new GetCollection(normalizationContext: ['groups' => [ApiGroups::EPISODE_READ]]),
        new Get(normalizationContext: ['groups' => [ApiGroups::EPISODE_READ]]),
    ],
    openapi: new OpenApiOperation(tags: ['Episode']),
)]
#[ORM\Entity(repositoryClass: EpisodeRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_EPISODE_SEASON_NUMBER', fields: ['season', 'episodeNumber'])]
class Episode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column]
    private ?int $episodeNumber = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $overview = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $airDate = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column(nullable: true)]
    private ?int $runtime = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stillPath = null;

    #[Groups([ApiGroups::EPISODE_READ])]
    #[ORM\ManyToOne(inversedBy: 'episodes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Season $season = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEpisodeNumber(): ?int
    {
        return $this->episodeNumber;
    }

    public function setEpisodeNumber(int $episodeNumber): static
    {
        $this->episodeNumber = $episodeNumber;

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

    public function getRuntime(): ?int
    {
        return $this->runtime;
    }

    public function setRuntime(?int $runtime): static
    {
        $this->runtime = $runtime;

        return $this;
    }

    public function getStillPath(): ?string
    {
        return $this->stillPath;
    }

    public function setStillPath(?string $stillPath): static
    {
        $this->stillPath = $stillPath;

        return $this;
    }

    public function getSeason(): ?Season
    {
        return $this->season;
    }

    public function setSeason(?Season $season): static
    {
        $this->season = $season;

        return $this;
    }
}
