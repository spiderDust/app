<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\Groups as ApiGroups;
use App\Repository\TitleVideoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    openapi: new OpenApiOperation(tags: ['Video']),
    operations: [
        new GetCollection(normalizationContext: ['groups' => [ApiGroups::VIDEO_READ]]),
        new Get(normalizationContext: ['groups' => [ApiGroups::VIDEO_READ]]),
    ],
)]
#[ORM\Entity(repositoryClass: TitleVideoRepository::class)]
class TitleVideo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[Groups([ApiGroups::VIDEO_READ])]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups([ApiGroups::VIDEO_READ])]
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[Groups([ApiGroups::VIDEO_READ])]
    #[ORM\Column(length: 255)]
    private ?string $url = null;

    #[Groups([ApiGroups::VIDEO_READ])]
    #[ORM\Column(length: 50)]
    private ?string $type = null;

    #[Groups([ApiGroups::VIDEO_READ])]
    #[ORM\ManyToOne(inversedBy: 'titleVideos')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Title $title = null;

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

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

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
}
