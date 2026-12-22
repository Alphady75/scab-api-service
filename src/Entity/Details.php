<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Repository\DetailsRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: DetailsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Details
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['engagement:read', 'details:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'details')]
    #[Groups(['engagement:read'])]
    private ?Article $article = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $prixUnitaire = null;

    #[ORM\Column]
    #[Groups(['engagement:read'])]
    private ?int $quantite = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $remise = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $tva = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $htCommande = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['engagement:read'])]
    private ?int $montant = null;

    #[ORM\ManyToOne(inversedBy: 'details')]
    #[JoinColumn(onDelete: 'CASCADE')]
    private ?Engagement $engagement = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticle(): ?Article
    {
        return $this->article;
    }

    public function setArticle(?Article $article): static
    {
        $this->article = $article;

        return $this;
    }

    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;

        return $this;
    }

    public function getRemise(): ?int
    {
        return $this->remise;
    }

    public function setRemise(?int $remise): static
    {
        $this->remise = $remise;

        return $this;
    }

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(int $tva): static
    {
        $this->tva = $tva;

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

    public function getPrixUnitaire(): ?int
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(?int $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;

        return $this;
    }

    public function getHtCommande(): ?int
    {
        return $this->htCommande;
    }

    public function setHtCommande(?int $htCommande): static
    {
        $this->htCommande = $htCommande;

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
}
