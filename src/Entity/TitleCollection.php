<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Repository\TitleCollectionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new GetCollection(normalizationContext: ['groups' => [ApiGroups::COLLECTION_READ]]),
        new Get(normalizationContext: ['groups' => [ApiGroups::COLLECTION_READ]]),
    ],
    openapi: new OpenApiOperation(tags: ['Collection']),
)]
#[ORM\Entity(repositoryClass: TitleCollectionRepository::class)]
class TitleCollection
{
    #[Groups([ApiGroups::COLLECTION_READ])]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::COLLECTION_READ, ApiGroups::COLLECTION_WRITE])]
    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[Groups([ApiGroups::COLLECTION_READ, ApiGroups::COLLECTION_WRITE])]
    #[ORM\Column(length: 100, unique: true)]
    private ?string $slug = null;

    /**
     * @var Collection<int, Title>
     */
    #[ORM\OneToMany(targetEntity: Title::class, mappedBy: 'collection')]
    private Collection $titles;

    public function __construct()
    {
        $this->titles = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    /**
     * @return Collection<int, Title>
     */
    public function getTitles(): Collection
    {
        return $this->titles;
    }

    public function addTitle(Title $title): static
    {
        if (!$this->titles->contains($title)) {
            $this->titles->add($title);
            $title->setCollection($this);
        }

        return $this;
    }

    public function removeTitle(Title $title): static
    {
        if ($this->titles->removeElement($title)) {
            if ($title->getCollection() === $this) {
                $title->setCollection(null);
            }
        }

        return $this;
    }
}
