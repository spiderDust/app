<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Enum\CreditCategory;
use App\Enum\CreditJob;
use App\Repository\CreditRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new GetCollection(normalizationContext: ['groups' => [ApiGroups::CREDIT_READ]]),
        new Get(normalizationContext: ['groups' => [ApiGroups::CREDIT_READ]]),
    ],
    openapi: new OpenApiOperation(tags: ['Credit']),
)]
#[ORM\Entity(repositoryClass: CreditRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_CREDIT_TITLE_PERSON_CATEGORY', fields: ['title', 'person', 'category'])]
#[ORM\Index(name: 'idx_credit_title_category', columns: ['title_id', 'category'])]
class Credit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\Column(enumType: CreditCategory::class)]
    private ?CreditCategory $category = null;

    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $characterName = null;

    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\Column(enumType: CreditJob::class, nullable: true)]
    private ?CreditJob $job = null;

    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\Column(nullable: true)]
    private ?int $billingOrder = null;

    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\ManyToOne(inversedBy: 'credits')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Title $title = null;

    #[Groups([ApiGroups::CREDIT_READ])]
    #[ORM\ManyToOne(inversedBy: 'credits')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Person $person = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): ?CreditCategory
    {
        return $this->category;
    }

    public function setCategory(CreditCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getCharacterName(): ?string
    {
        return $this->characterName;
    }

    public function setCharacterName(?string $characterName): static
    {
        $this->characterName = $characterName;

        return $this;
    }

    public function getJob(): ?CreditJob
    {
        return $this->job;
    }

    public function setJob(?CreditJob $job): static
    {
        $this->job = $job;

        return $this;
    }

    public function getBillingOrder(): ?int
    {
        return $this->billingOrder;
    }

    public function setBillingOrder(?int $billingOrder): static
    {
        $this->billingOrder = $billingOrder;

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

    public function getPerson(): ?Person
    {
        return $this->person;
    }

    public function setPerson(?Person $person): static
    {
        $this->person = $person;

        return $this;
    }
}
