<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\WatchedStatus;
use App\Repository\WatchedTitleRepository;
use App\Traits\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WatchedTitleRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'UNIQ_WATCHED_OWNER_TITLE', fields: ['owner', 'title'])]
class WatchedTitle
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $watchedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $note = null;

    #[ORM\ManyToOne(inversedBy: 'watchedTitles')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $owner = null;

    #[ORM\ManyToOne(inversedBy: 'watchedTitles')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Title $title = null;

    #[ORM\Column(enumType: WatchedStatus::class)]
    private WatchedStatus $status = WatchedStatus::Wishlist;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWatchedAt(): ?\DateTimeImmutable
    {
        return $this->watchedAt;
    }

    public function setWatchedAt(?\DateTimeImmutable $watchedAt): static
    {
        $this->watchedAt = $watchedAt;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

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

    public function getStatus(): WatchedStatus
    {
        return $this->status;
    }

    public function setStatus(WatchedStatus $status): static
    {
        $this->status = $status;

        return $this;
    }
}
