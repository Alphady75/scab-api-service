<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\EngagementStatut;
use App\Repository\StepRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: StepRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Step
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'step:read',
        'validation:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'step:read',
        'validation:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?string $code = null;

    #[ORM\Column]
    #[Groups([
        'step:read',
        'validation:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?int $niveau = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'step:read',
        'validation:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'step:read',
        'validation:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    #[Groups([
        'step:read',
    ])]
    private ?Demande $demande = null;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    #[Groups([
        'step:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?Validateur $validateur = null;

    /**
     * @var Collection<int, Validation>
     */
    #[ORM\OneToMany(targetEntity: Validation::class, mappedBy: 'step')]
    #[Groups([
        'step:read',
        'engagement:read',
        'demande:read'
    ])]
    private Collection $validations;

    #[ORM\Column(nullable: true, enumType: EngagementStatut::class)]
    #[Groups([
        'step:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?EngagementStatut $statut = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Groups([
        'validation:read',
        'engagement:read',
        'step:read'
    ])]
    private ?bool $isCurrente = null;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'validation:read',
        'engagement:read',
        'step:read'
    ])]
    private ?bool $isCompleted = null;

    #[ORM\Column(nullable: true, options: ['default' => 0])]
    #[Groups([
        'step:read',
        'validation:read',
        'engagement:read',
        'demande:read'
    ])]
    private ?bool $isFinal = null;

    #[ORM\ManyToOne(inversedBy: 'steps')]
    private ?Engagement $engagement = null;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'step')]
    private Collection $notifications;

    public function __construct()
    {
        $this->validations = new ArrayCollection();
        $this->notifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function isFinal(): ?bool
    {
        return $this->isFinal;
    }

    public function setIsFinal(?bool $isFinal): static
    {
        $this->isFinal = $isFinal;

        return $this;
    }

    public function getDemande(): ?Demande
    {
        return $this->demande;
    }

    public function setDemande(?Demande $demande): static
    {
        $this->demande = $demande;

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

    public function getNiveau(): ?int
    {
        return $this->niveau;
    }

    public function setNiveau(int $niveau): static
    {
        $this->niveau = $niveau;

        return $this;
    }

    /**
     * @return Collection<int, Validation>
     */
    public function getValidations(): Collection
    {
        return $this->validations;
    }

    public function addValidation(Validation $validation): static
    {
        if (!$this->validations->contains($validation)) {
            $this->validations->add($validation);
            $validation->setStep($this);
        }

        return $this;
    }

    public function removeValidation(Validation $validation): static
    {
        if ($this->validations->removeElement($validation)) {
            // set the owning side to null (unless already changed)
            if ($validation->getStep() === $this) {
                $validation->setStep(null);
            }
        }

        return $this;
    }

    public function isCurrente(): ?bool
    {
        return $this->isCurrente;
    }

    public function setIsCurrente(bool $isCurrente): static
    {
        $this->isCurrente = $isCurrente;

        return $this;
    }

    public function __toString()
    {
        return $this->getName() ?? "";
    }

    public function getStatut(): ?EngagementStatut
    {
        return $this->statut;
    }

    public function setStatut(?EngagementStatut $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getEngagement(): ?Engagement
    {
        return $this->engagement;
    }

    public function setEngagement(?Engagement $engagement): static
    {
        $this->engagement = $engagement;

        return $this;
    }

    public function getValidateur(): ?Validateur
    {
        return $this->validateur;
    }

    public function setValidateur(?Validateur $validateur): static
    {
        $this->validateur = $validateur;

        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): static
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setStep($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): static
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getStep() === $this) {
                $notification->setStep(null);
            }
        }

        return $this;
    }

    public function isCompleted(): ?bool
    {
        return $this->isCompleted;
    }

    public function setIsCompleted(?bool $isCompleted): static
    {
        $this->isCompleted = $isCompleted;

        return $this;
    }
}
