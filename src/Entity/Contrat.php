<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\ContratStatut;
use App\Repository\ContratRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ContratRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Contrat
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'fournisseur:read',
        'engagement:read',
        'contrat:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'fournisseur:read',
        'engagement:read',
        'contrat:read'
    ])]
    private ?string $reference = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['fournisseur:read', 'contrat:read'])]
    private ?string $objet = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['fournisseur:read', 'contrat:read'])]
    private ?int $montant = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['fournisseur:read', 'contrat:read'])]
    private ?\DateTime $dateDebut = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['fournisseur:read', 'contrat:read'])]
    private ?\DateTime $dateFin = null;

    #[ORM\Column(enumType: ContratStatut::class)]
    #[Groups(['fournisseur:read', 'contrat:read'])]
    private ?ContratStatut $statut = null;

    #[ORM\ManyToOne(inversedBy: 'contrats')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['contrat:read'])]
    private ?Fournisseur $fournisseur = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read', 'contrat:read'])]
    private ?string $document = null;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(targetEntity: Engagement::class, mappedBy: 'contrat')]
    private Collection $engagements;

    public function __construct()
    {
        $this->engagements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getObjet(): ?string
    {
        return $this->objet;
    }

    public function setObjet(string $objet): static
    {
        $this->objet = $objet;

        return $this;
    }

    public function getMontant(): ?int
    {
        return $this->montant;
    }

    public function setMontant(?int $montant): static
    {
        $this->montant = $montant;

        return $this;
    }

    public function getDateDebut(): ?\DateTime
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?\DateTime $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?\DateTime
    {
        return $this->dateFin;
    }

    public function setDateFin(?\DateTime $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getStatut(): ?ContratStatut
    {
        return $this->statut;
    }

    public function setStatut(ContratStatut $statut): static
    {
        $this->statut = $statut;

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

    public function getDocument(): ?string
    {
        return $this->document;
    }

    public function setDocument(?string $document): static
    {
        $this->document = $document;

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
            $engagement->setContrat($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): static
    {
        if ($this->engagements->removeElement($engagement)) {
            // set the owning side to null (unless already changed)
            if ($engagement->getContrat() === $this) {
                $engagement->setContrat(null);
            }
        }

        return $this;
    }

    public function __toString()
    {
        return $this->getReference() ?? "";
    }
}
