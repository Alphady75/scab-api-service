<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\EngagementStatut;
use App\Repository\ValidationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ValidationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Validation
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'validations')]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validation:read'
    ])]
    private ?User $auteur = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validation:read'
    ])]
    private ?string $description = null;

    #[ORM\Column(enumType: EngagementStatut::class)]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validation:read'
    ])]
    private ?EngagementStatut $statut = null;

    #[ORM\ManyToOne(inversedBy: 'validations')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups([
        'validation:read'
    ])]
    private ?Step $step = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteur(): ?User
    {
        return $this->auteur;
    }

    public function setAuteur(?User $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getStatut(): ?EngagementStatut
    {
        return $this->statut;
    }

    public function setStatut(EngagementStatut $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getStep(): ?Step
    {
        return $this->step;
    }

    public function setStep(?Step $step): static
    {
        $this->step = $step;

        return $this;
    }
}
