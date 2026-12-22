<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\EngagementNature;
use App\Enum\EngagementStatut;
use App\Enum\NextStepEnum;
use App\Enum\StepEnum;
use App\Repository\EngagementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: EngagementRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Engagement
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'engagement:read',
        'notification:read'
    ])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups([
        'engagement:read',
        'notification:read'
    ])]
    private ?\DateTime $date = null;

    #[ORM\ManyToOne(inversedBy: 'engagements')]
    #[Groups(['engagement:read'])]
    private ?Annee $annee = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'engagement:read',
        'notification:read'
    ])]
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'engagements')]
    #[Groups(['engagement:read'])]
    private ?Service $service = null;

    #[ORM\ManyToOne(inversedBy: 'serconsoengagements')]
    #[Groups(['engagement:read'])]
    private ?Service $serviceConsommateur = null;

    #[ORM\ManyToOne(inversedBy: 'engagements')]
    #[Groups(['engagement:read'])]
    private ?Fournisseur $fournisseur = null;

    #[ORM\ManyToOne(inversedBy: 'engagements')]
    #[Groups(['engagement:read'])]
    private ?Contrat $contrat = null;

    #[ORM\Column(enumType: EngagementNature::class)]
    #[Groups(['engagement:read'])]
    private ?EngagementNature $nature = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $resteConsomme = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['engagement:read'])]
    private ?string $dossier = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $engChange = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['engagement:read'])]
    private ?string $categorieComptable = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['engagement:read'])]
    private ?string $description = null;

    /**
     * @var Collection<int, Details>
     */
    #[ORM\OneToMany(targetEntity: Details::class, mappedBy: 'engagement')]
    #[Groups(['engagement:read'])]
    private Collection $details;

    #[ORM\ManyToOne(inversedBy: 'engagements')]
    #[Groups(['engagement:read'])]
    private ?User $createdBy = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?\DateTime $afbDebut = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?\DateTime $afbFin = null;

    #[ORM\ManyToOne(inversedBy: 'engagements')]
    #[Groups(['engagement:read'])]
    private ?Devise $devise = null;

    #[ORM\Column(length: 255)]
    private ?string $natureDepense = null;

    #[ORM\Column(enumType: EngagementStatut::class)]
    #[Groups(['engagement:read'])]
    private ?EngagementStatut $statut = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $total = null;

    #[ORM\Column(nullable: true, enumType: StepEnum::class)]
    #[Groups([
        'demande:read',
        'engagement:read',
        'step:read'
    ])]
    private ?StepEnum $currenteStep = null;

    #[ORM\Column(nullable: true, enumType: NextStepEnum::class)]
    #[Groups([
        'demande:read',
        'engagement:read',
        'step:read'
    ])]
    private ?NextStepEnum $nextStep = null;

    /**
     * @var Collection<int, Step>
     */
    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'engagement')]
    #[Groups(['engagement:read'])]
    private Collection $steps;

    /**
     * @var Collection<int, Validateur>
     */
    #[ORM\ManyToMany(targetEntity: Validateur::class, inversedBy: 'engagements')]
    private Collection $validateurs;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'engagement')]
    private Collection $notifications;

    public function __construct()
    {
        $this->details = new ArrayCollection();
        $this->steps = new ArrayCollection();
        $this->validateurs = new ArrayCollection();
        $this->notifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): ?\DateTime
    {
        return $this->date;
    }

    public function setDate(\DateTime $date): static
    {
        $this->date = $date;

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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getFournisseur(): ?Fournisseur
    {
        return $this->fournisseur;
    }

    public function setFournisseur(?Fournisseur $fournisseur): static
    {
        $this->fournisseur = $fournisseur;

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

    public function getResteConsomme(): ?int
    {
        return $this->resteConsomme;
    }

    public function setResteConsomme(?int $resteConsomme): static
    {
        $this->resteConsomme = $resteConsomme;

        return $this;
    }

    public function getNature(): ?EngagementNature
    {
        return $this->nature;
    }

    public function setNature(EngagementNature $nature): static
    {
        $this->nature = $nature;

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

    public function getContrat(): ?Contrat
    {
        return $this->contrat;
    }

    public function setContrat(?Contrat $contrat): static
    {
        $this->contrat = $contrat;

        return $this;
    }

    /**
     * @return Collection<int, Details>
     */
    public function getDetails(): Collection
    {
        return $this->details;
    }

    public function addDetail(Details $detail): static
    {
        if (!$this->details->contains($detail)) {
            $this->details->add($detail);
            $detail->setEngagement($this);
        }

        return $this;
    }

    public function removeDetail(Details $detail): static
    {
        if ($this->details->removeElement($detail)) {
            // set the owning side to null (unless already changed)
            if ($detail->getEngagement() === $this) {
                $detail->setEngagement(null);
            }
        }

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

    public function getAfbDebut(): ?\DateTime
    {
        return $this->afbDebut;
    }

    public function setAfbDebut(?\DateTime $afbDebut): static
    {
        $this->afbDebut = $afbDebut;

        return $this;
    }

    public function getAfbFin(): ?\DateTime
    {
        return $this->afbFin;
    }

    public function setAfbFin(?\DateTime $afbFin): static
    {
        $this->afbFin = $afbFin;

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

    public function getNatureDepense(): ?string
    {
        return $this->natureDepense;
    }

    public function setNatureDepense(?string $natureDepense): static
    {
        $this->natureDepense = $natureDepense;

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

    public function getTotal(): ?int
    {
        return $this->total;
    }

    public function setTotal(?int $total): static
    {
        $this->total = $total;

        return $this;
    }

    public function __toString()
    {
        return $this->getName() ?? "";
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
            $step->setEngagement($this);
        }

        return $this;
    }

    public function removeStep(Step $step): static
    {
        if ($this->steps->removeElement($step)) {
            // set the owning side to null (unless already changed)
            if ($step->getEngagement() === $this) {
                $step->setEngagement(null);
            }
        }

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

    public function getNextStep(): ?NextStepEnum
    {
        return $this->nextStep;
    }

    public function setNextStep(?NextStepEnum $nextStep): static
    {
        $this->nextStep = $nextStep;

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
            $notification->setEngagement($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): static
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getEngagement() === $this) {
                $notification->setEngagement(null);
            }
        }

        return $this;
    }

    public function getDossier(): ?string
    {
        return $this->dossier;
    }

    public function setDossier(?string $dossier): static
    {
        $this->dossier = $dossier;

        return $this;
    }

    public function getEngChange(): ?int
    {
        return $this->engChange;
    }

    public function setEngChange(?int $engChange): static
    {
        $this->engChange = $engChange;

        return $this;
    }

    public function getCategorieComptable(): ?string
    {
        return $this->categorieComptable;
    }

    public function setCategorieComptable(?string $categorieComptable): static
    {
        $this->categorieComptable = $categorieComptable;

        return $this;
    }
}
