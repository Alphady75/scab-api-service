<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Repository\ValidateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ValidateurRepository::class)]
//#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_VALIDEUR', fields: ['code'])]
#[ORM\HasLifecycleCallbacks]
class Validateur
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validateur:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $code = null;

    /**
     * @var Collection<int, Step>
     */
    #[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'validateur')]
    private Collection $steps;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\ManyToMany(targetEntity: Engagement::class, mappedBy: 'validateurs')]
    private Collection $engagements;

    /**
     * @var Collection<int, Demande>
     */
    #[ORM\ManyToMany(targetEntity: Demande::class, mappedBy: 'validateurs')]
    private Collection $demandes;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validateur:read'
    ])]
    private ?string $signature = null;

    #[ORM\ManyToOne(inversedBy: 'validateurs')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validateur:read'
    ])]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'validateurs')]
    #[Groups([
        'step:read',
        'demande:read',
        'engagement:read',
        'validateur:read'
    ])]
    private ?User $delegateTo = null;

    public function __construct()
    {
        $this->steps = new ArrayCollection();
        $this->engagements = new ArrayCollection();
        $this->demandes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = $code;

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
            $step->setValidateur($this);
        }

        return $this;
    }

    public function removeStep(Step $step): static
    {
        if ($this->steps->removeElement($step)) {
            // set the owning side to null (unless already changed)
            if ($step->getValidateur() === $this) {
                $step->setValidateur(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Engagement>
     */
    public function getEngagements(): Collection
    {
        return $this->engagements;
    }

    public function addEngagement(Engagement $engagement): static
    {
        if (!$this->engagements->contains($engagement)) {
            $this->engagements->add($engagement);
            $engagement->addValidateur($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): static
    {
        if ($this->engagements->removeElement($engagement)) {
            $engagement->removeValidateur($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Demande>
     */
    public function getDemandes(): Collection
    {
        return $this->demandes;
    }

    public function addDemande(Demande $demande): static
    {
        if (!$this->demandes->contains($demande)) {
            $this->demandes->add($demande);
            $demande->addValidateur($this);
        }

        return $this;
    }

    public function removeDemande(Demande $demande): static
    {
        if ($this->demandes->removeElement($demande)) {
            $demande->removeValidateur($this);
        }

        return $this;
    }

    public function getSignature(): ?string
    {
        return $this->signature;
    }

    public function setSignature(?string $signature): static
    {
        $this->signature = $signature;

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

    public function getDelegateTo(): ?User
    {
        return $this->delegateTo;
    }

    public function setDelegateTo(?User $delegateTo): static
    {
        $this->delegateTo = $delegateTo;

        return $this;
    }
}
