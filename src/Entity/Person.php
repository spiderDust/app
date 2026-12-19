<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Repository\PersonRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    openapi: new OpenApiOperation(tags: ['Person']),
    operations: [
        new GetCollection(normalizationContext: ['groups' => [ApiGroups::PERSON_READ]]),
        new Get(normalizationContext: ['groups' => [ApiGroups::PERSON_READ]]),
    ],
)]
#[ORM\Entity(repositoryClass: PersonRepository::class)]
class Person
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[Groups([ApiGroups::PERSON_READ])]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::PERSON_READ])]
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[Groups([ApiGroups::PERSON_READ])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $profilePath = null;

    #[Groups([ApiGroups::PERSON_READ])]
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $tmdbId = null;

    /**
     * @var Collection<int, Credit>
     */
    #[Groups([ApiGroups::PERSON_READ])]
    #[ORM\OneToMany(targetEntity: Credit::class, mappedBy: 'person')]
    private Collection $credits;

    public function __construct()
    {
        $this->credits = new ArrayCollection();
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

    public function getProfilePath(): ?string
    {
        return $this->profilePath;
    }

    public function setProfilePath(?string $profilePath): static
    {
        $this->profilePath = $profilePath;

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

    /**
     * @return Collection<int, Credit>
     */
    public function getCredits(): Collection
    {
        return $this->credits;
    }

    public function addCredit(Credit $credit): static
    {
        if (!$this->credits->contains($credit)) {
            $this->credits->add($credit);
            $credit->setPerson($this);
        }

        return $this;
    }

    public function removeCredit(Credit $credit): static
    {
        if ($this->credits->removeElement($credit)) {
            // set the owning side to null (unless already changed)
            if ($credit->getPerson() === $this) {
                $credit->setPerson(null);
            }
        }

        return $this;
    }
}
