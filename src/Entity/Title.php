<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Enum\TitleType;
use App\Repository\TitleRepository;
use App\Traits\SoftDeletableTrait;
use App\Traits\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ApiResource(
    operations: [
        new GetCollection(normalizationContext: ['groups' => ApiGroups::TITLE_READ_CONTEXT]),
        new Get(normalizationContext: ['groups' => ApiGroups::TITLE_READ_CONTEXT]),
    ],
    openapi: new OpenApiOperation(tags: ['Title']),
)]
#[ORM\Entity(repositoryClass: TitleRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(name: 'idx_title_type', columns: ['type'])]
class Title
{
    use SoftDeletableTrait;
    use TimestampableTrait;

    #[Groups([ApiGroups::TITLE_READ])]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(enumType: TitleType::class)]
    private ?TitleType $type = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 255, unique: true)]
    private ?string $slug = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $originalName = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $overview = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $releaseDate = null;

    #[Groups([ApiGroups::TITLE_READ])]
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $firstAirDate = null;

    #[Groups([ApiGroups::TITLE_READ])]
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastAirDate = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(nullable: true)]
    private ?int $runtime = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $posterPath = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $backdropPath = null;

    /** @var array<string, string>|null */
    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(nullable: true)]
    private ?array $externalIds = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $imdbId = null;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $tmdbId = null;

    /**
     * @var Collection<int, Genre>
     */
    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\ManyToMany(targetEntity: Genre::class, inversedBy: 'titles')]
    private Collection $genres;

    #[Groups([ApiGroups::TITLE_READ, ApiGroups::TITLE_WRITE])]
    #[ORM\ManyToOne(inversedBy: 'titles')]
    private ?TitleCollection $collection = null;

    public function __construct()
    {
        $this->genres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?TitleType
    {
        return $this->type;
    }

    public function setType(TitleType $type): static
    {
        $this->type = $type;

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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getOriginalName(): ?string
    {
        return $this->originalName;
    }

    public function setOriginalName(?string $originalName): static
    {
        $this->originalName = $originalName;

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

    public function getReleaseDate(): ?\DateTimeImmutable
    {
        return $this->releaseDate;
    }

    public function setReleaseDate(?\DateTimeImmutable $releaseDate): static
    {
        $this->releaseDate = $releaseDate;

        return $this;
    }

    public function getFirstAirDate(): ?\DateTimeImmutable
    {
        return $this->firstAirDate;
    }

    public function setFirstAirDate(?\DateTimeImmutable $firstAirDate): static
    {
        $this->firstAirDate = $firstAirDate;

        return $this;
    }

    public function getLastAirDate(): ?\DateTimeImmutable
    {
        return $this->lastAirDate;
    }

    public function setLastAirDate(?\DateTimeImmutable $lastAirDate): static
    {
        $this->lastAirDate = $lastAirDate;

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

    public function getPosterPath(): ?string
    {
        return $this->posterPath;
    }

    public function setPosterPath(?string $posterPath): static
    {
        $this->posterPath = $posterPath;

        return $this;
    }

    public function getBackdropPath(): ?string
    {
        return $this->backdropPath;
    }

    public function setBackdropPath(?string $backdropPath): static
    {
        $this->backdropPath = $backdropPath;

        return $this;
    }

    /** @return array<string, string>|null */
    public function getExternalIds(): ?array
    {
        return $this->externalIds;
    }

    /** @param array<string, string>|null $externalIds */
    public function setExternalIds(?array $externalIds): static
    {
        $this->externalIds = $externalIds;

        return $this;
    }

    public function getImdbId(): ?string
    {
        return $this->imdbId;
    }

    public function setImdbId(?string $imdbId): static
    {
        $this->imdbId = $imdbId;

        return $this;
    }

    public function getTmdbId(): ?string
    {
        return $this->tmdbId;
    }

    public function setTmdbId(?string $tmdbId): static
    {
        $this->tmdbId = $tmdbId;

        return $this;
    }

    #[Assert\Callback]
    public function validateExternalIds(ExecutionContextInterface $context): void
    {
        if (!$this->imdbId && !$this->tmdbId) {
            $context->buildViolation('Provide an IMDb ID or a TMDB ID.')
                ->atPath('imdbId')
                ->addViolation();
        }
    }

    /**
     * @return Collection<int, Genre>
     */
    public function getGenres(): Collection
    {
        return $this->genres;
    }

    public function addGenre(Genre $genre): static
    {
        if (!$this->genres->contains($genre)) {
            $this->genres->add($genre);
        }

        return $this;
    }

    public function removeGenre(Genre $genre): static
    {
        $this->genres->removeElement($genre);

        return $this;
    }

    public function getCollection(): ?TitleCollection
    {
        return $this->collection;
    }

    public function setCollection(?TitleCollection $collection): static
    {
        $this->collection = $collection;

        return $this;
    }
}
