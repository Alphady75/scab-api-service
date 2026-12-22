<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Repository\PermissionRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PermissionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Permission
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'permissions')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['user:read'])]
    private ?Module $module = null;

    #[ORM\ManyToOne(inversedBy: 'permissions')]
    #[JoinColumn(onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['user:read'])]
    private ?bool $canShow = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['user:read'])]
    private ?bool $canAdd = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['user:read'])]
    private ?bool $canEdit = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups(['user:read'])]
    private ?bool $canDelete = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['user:read'])]
    private ?bool $isActif = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['user:read'])]
    private ?bool $isHome = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getModule(): ?Module
    {
        return $this->module;
    }

    public function setModule(?Module $module): static
    {
        $this->module = $module;

        return $this;
    }

    public function isCanShow(): ?bool
    {
        return $this->canShow;
    }

    public function setCanShow(bool $canShow): static
    {
        $this->canShow = $canShow;

        return $this;
    }

    public function isCanAdd(): ?bool
    {
        return $this->canAdd;
    }

    public function setCanAdd(bool $canAdd): static
    {
        $this->canAdd = $canAdd;

        return $this;
    }

    public function isCanEdit(): ?bool
    {
        return $this->canEdit;
    }

    public function setCanEdit(bool $canEdit): static
    {
        $this->canEdit = $canEdit;

        return $this;
    }

    public function isCanDelete(): ?bool
    {
        return $this->canDelete;
    }

    public function setCanDelete(bool $canDelete): static
    {
        $this->canDelete = $canDelete;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function isActif(): ?bool
    {
        return $this->isActif;
    }

    public function setIsActif(?bool $isActif): static
    {
        $this->isActif = $isActif;

        return $this;
    }

    public function isHome(): ?bool
    {
        return $this->isHome;
    }

    public function setIsHome(?bool $isHome): static
    {
        $this->isHome = $isHome;

        return $this;
    }
}
