<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\AnneeStatut;
use App\Repository\AnneeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: AnneeRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Annee
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'annee:read',
        'demande:read',
        'engagement:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'annee:read',
        'demande:read',
        'engagement:read'
    ])]
    private ?string $name = null;

    #[ORM\Column]
    #[Groups(['annee:read'])]
    private ?\DateTime $startAt = null;

    #[ORM\Column]
    #[Groups(['annee:read'])]
    private ?\DateTime $endAt = null;

    #[ORM\Column(enumType: AnneeStatut::class)]
    #[Groups(['annee:read'])]
    private ?AnneeStatut $statut = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['annee:read'])]
    private ?string $objectif = null;

    /**
     * @var Collection<int, Demande>
     */
    #[ORM\OneToMany(targetEntity: Demande::class, mappedBy: 'annee')]
    private Collection $demandes;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(targetEntity: Engagement::class, mappedBy: 'annee')]
    private Collection $engagements;

    public function __construct()
    {
        $this->demandes = new ArrayCollection();
        $this->engagements = new ArrayCollection();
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

    public function getStartAt(): ?\DateTime
    {
        return $this->startAt;
    }

    public function setStartAt(\DateTime $startAt): static
    {
        $this->startAt = $startAt;

        return $this;
    }

    public function getEndAt(): ?\DateTime
    {
        return $this->endAt;
    }

    public function setEndAt(\DateTime $endAt): static
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function getObjectif(): ?string
    {
        return $this->objectif;
    }

    public function setObjectif(?string $objectif): static
    {
        $this->objectif = $objectif;

        return $this;
    }

    public function getStatut(): ?AnneeStatut
    {
        return $this->statut;
    }

    public function setStatut(AnneeStatut $statut): static
    {
        $this->statut = $statut;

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
            $demande->setAnnee($this);
        }

        return $this;
    }

    public function removeDemande(Demande $demande): static
    {
        if ($this->demandes->removeElement($demande)) {
            // set the owning side to null (unless already changed)
            if ($demande->getAnnee() === $this) {
                $demande->setAnnee(null);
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
            $engagement->setAnnee($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): static
    {
        if ($this->engagements->removeElement($engagement)) {
            // set the owning side to null (unless already changed)
            if ($engagement->getAnnee() === $this) {
                $engagement->setAnnee(null);
            }
        }

        return $this;
    }

    public function __toString()
    {
        return $this->getName() ?? "";
    }
}
