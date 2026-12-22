<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\CategorieEnum;
use App\Enum\EngagementStatut;
use App\Enum\NextStepEnum;
use App\Enum\StepEnum;
use App\Repository\DemandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: DemandeRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Demande
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'demande:read',
        'notification:read',
        'step:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(nullable: true, enumType: CategorieEnum::class)]
    #[Groups([
        'demande:read',
        'notification:read',
        'step:read'
    ])]
    private ?CategorieEnum $categorie = null;

    #[ORM\ManyToOne(inversedBy: 'demandes')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups([
        'demande:read'
    ])]
    private ?Annee $annee = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'demande:read',
        'notification:read',
        'step:read'
    ])]
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'demandes')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?Service $service = null;

    #[ORM\Column]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?int $montant = null;

    #[ORM\ManyToOne(inversedBy: 'demandes')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?Devise $devise = null;

    #[ORM\Column(nullable: true, enumType: EngagementStatut::class)]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?EngagementStatut $statut = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?string $auteur = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'demandes')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?User $createdBy = null;

    #[ORM\Column(nullable: true, enumType: StepEnum::class)]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?StepEnum $currenteStep = null;

    #[ORM\Column(nullable: true, enumType: NextStepEnum::class)]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private ?NextStepEnum $nextStep = null;

    /**
     * @var Collection<int, Step>
     */
    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'demande')]
    #[Groups([
        'demande:read',
        'step:read'
    ])]
    private Collection $steps;

    /**
     * @var Collection<int, Validateur>
     */
    #[ORM\ManyToMany(targetEntity: Validateur::class, inversedBy: 'demandes')]
    #[Groups([
        'demande:read',
        'validateur:read'
    ])]
    private Collection $validateurs;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'demande')]
    private Collection $notifications;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $piece = null;

    #[ORM\ManyToOne(inversedBy: 'consDemandes')]
    #[Groups([
        'demande:read',
        'validateur:read'
    ])]
    private ?Service $serviceConsommateur = null;

    #[ORM\Column(nullable: true)]
    #[Groups([
        'demande:read',
        'validateur:read'
    ])]
    private ?int $demChange = null;

    public function __construct()
    {
        $this->steps = new ArrayCollection();
        $this->validateurs = new ArrayCollection();
        $this->notifications = new ArrayCollection();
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

    public function getMontant(): ?int
    {
        return $this->montant;
    }

    public function setMontant(int $montant): static
    {
        $this->montant = $montant;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getAnnee(): ?Annee
    {
        return $this->annee;
    }

    public function setAnnee(?Annee $annee): static
    {
        $this->annee = $annee;

        return $this;
    }

    public function getService(): ?Service
    {
        return $this->service;
    }

    public function setService(?Service $service): static
    {
        $this->service = $service;

        return $this;
    }

    public function getDevise(): ?Devise
    {
        return $this->devise;
    }

    public function setDevise(?Devise $devise): static
    {
        $this->devise = $devise;

        return $this;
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

    public function getAuteur(): ?string
    {
        return $this->auteur;
    }

    public function setAuteur(?string $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getCategorie(): ?CategorieEnum
    {
        return $this->categorie;
    }

    public function setCategorie(?CategorieEnum $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getCurrenteStep(): ?StepEnum
    {
        return $this->currenteStep;
    }

    public function setCurrenteStep(?StepEnum $currenteStep): static
    {
        $this->currenteStep = $currenteStep;

        return $this;
    }

    /**
     * @return Collection<int, Step>
     */
    public function getSteps(): Collection
    {
        return $this->steps;
    }

    public function addStep(Step $step): static
    {
        if (!$this->steps->contains($step)) {
            $this->steps->add($step);
            $step->setDemande($this);
        }

        return $this;
    }

    public function removeStep(Step $step): static
    {
        if ($this->steps->removeElement($step)) {
            // set the owning side to null (unless already changed)
            if ($step->getDemande() === $this) {
                $step->setDemande(null);
            }
        }

        return $this;
    }

    public function __toString()
    {
        return $this->getName() ?? "";
    }

    public function getNextStep(): ?NextStepEnum
    {
        return $this->nextStep;
    }

    public function setNextStep(?NextStepEnum $nextStep): static
    {
        $this->nextStep = $nextStep;

        return $this;
    }

    /**
     * @return Collection<int, Validateur>
     */
    public function getValidateurs(): Collection
    {
        return $this->validateurs;
    }

    public function addValidateur(Validateur $validateur): static
    {
        if (!$this->validateurs->contains($validateur)) {
            $this->validateurs->add($validateur);
        }

        return $this;
    }

    public function removeValidateur(Validateur $validateur): static
    {
        $this->validateurs->removeElement($validateur);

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
            $notification->setDemande($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): static
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getDemande() === $this) {
                $notification->setDemande(null);
            }
        }

        return $this;
    }

    public function getPiece(): ?string
    {
        return $this->piece;
    }

    public function setPiece(?string $piece): static
    {
        $this->piece = $piece;

        return $this;
    }

    public function getServiceConsommateur(): ?Service
    {
        return $this->serviceConsommateur;
    }

    public function setServiceConsommateur(?Service $serviceConsommateur): static
    {
        $this->serviceConsommateur = $serviceConsommateur;

        return $this;
    }

    public function getDemChange(): ?int
    {
        return $this->demChange;
    }

    public function setDemChange(?int $demChange): static
    {
        $this->demChange = $demChange;

        return $this;
    }
}
