<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Enum\FournisseurStatut;
use App\Enum\FournisseurType;
use App\Repository\FournisseurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: FournisseurRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Fournisseur
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'fournisseur:read',
        'article:read',
        'engagement:read',
        'contrat:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'fournisseur:read',
        'article:read',
        'contrat:read',
        'engagement:read'
    ])]
    private ?string $raison_sociale = null;

    #[ORM\Column(nullable: true, enumType: FournisseurType::class)]
    #[Groups([
        'fournisseur:read',
        'article:read',
        'contrat:read',
        'engagement:read'
    ])]
    private ?FournisseurType $type = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $pays = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $ville = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $email = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $telephone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $fax = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $adresse1 = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $adresse2 = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['fournisseur:read'])]
    private ?string $adresse3 = null;

    #[ORM\Column(nullable: true, enumType: FournisseurStatut::class)]
    #[Groups(['fournisseur:read'])]
    private ?FournisseurStatut $statut = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['fournisseur:read', 'article:read'])]
    private ?string $description = null;

    /**
     * @var Collection<int, Article>
     */
    #[ORM\OneToMany(targetEntity: Article::class, mappedBy: 'fournisseur')]
    private Collection $articles;

    /**
     * @var Collection<int, Contrat>
     */
    #[ORM\OneToMany(targetEntity: Contrat::class, mappedBy: 'fournisseur')]
    #[Groups(['fournisseur:read'])]
    private Collection $contrats;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(targetEntity: Engagement::class, mappedBy: 'fournisseur')]
    private Collection $engagements;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'fournisseur:read',
        'contrat:read',
    ])]
    private ?string $compte = null;

    public function __construct()
    {
        $this->articles = new ArrayCollection();
        $this->contrats = new ArrayCollection();
        $this->engagements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRaisonSociale(): ?string
    {
        return $this->raison_sociale;
    }

    public function setRaisonSociale(string $raison_sociale): static
    {
        $this->raison_sociale = $raison_sociale;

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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * @return Collection<int, Article>
     */
    public function getArticles(): Collection
    {
        return $this->articles;
    }

    public function addArticle(Article $article): static
    {
        if (!$this->articles->contains($article)) {
            $this->articles->add($article);
            $article->setFournisseur($this);
        }

        return $this;
    }

    public function removeArticle(Article $article): static
    {
        if ($this->articles->removeElement($article)) {
            // set the owning side to null (unless already changed)
            if ($article->getFournisseur() === $this) {
                $article->setFournisseur(null);
            }
        }

        return $this;
    }

    public function getPays(): ?string
    {
        return $this->pays;
    }

    public function setPays(?string $pays): static
    {
        $this->pays = $pays;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getFax(): ?string
    {
        return $this->fax;
    }

    public function setFax(?string $fax): static
    {
        $this->fax = $fax;

        return $this;
    }

    /**
     * @return Collection<int, Contrat>
     */
    public function getContrats(): Collection
    {
        return $this->contrats;
    }

    public function addContrat(Contrat $contrat): static
    {
        if (!$this->contrats->contains($contrat)) {
            $this->contrats->add($contrat);
            $contrat->setFournisseur($this);
        }

        return $this;
    }

    public function removeContrat(Contrat $contrat): static
    {
        if ($this->contrats->removeElement($contrat)) {
            // set the owning side to null (unless already changed)
            if ($contrat->getFournisseur() === $this) {
                $contrat->setFournisseur(null);
            }
        }

        return $this;
    }

    public function getStatut(): ?FournisseurStatut
    {
        return $this->statut;
    }

    public function setStatut(?FournisseurStatut $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getType(): ?FournisseurType
    {
        return $this->type;
    }

    public function setType(?FournisseurType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getAdresse1(): ?string
    {
        return $this->adresse1;
    }

    public function setAdresse1(?string $adresse1): static
    {
        $this->adresse1 = $adresse1;

        return $this;
    }

    public function getAdresse2(): ?string
    {
        return $this->adresse2;
    }

    public function setAdresse2(?string $adresse2): static
    {
        $this->adresse2 = $adresse2;

        return $this;
    }

    public function getAdresse3(): ?string
    {
        return $this->adresse3;
    }

    public function setAdresse3(?string $adresse3): static
    {
        $this->adresse3 = $adresse3;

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
            $engagement->setFournisseur($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): static
    {
        if ($this->engagements->removeElement($engagement)) {
            // set the owning side to null (unless already changed)
            if ($engagement->getFournisseur() === $this) {
                $engagement->setFournisseur(null);
            }
        }

        return $this;
    }

    public function getCompte(): ?string
    {
        return $this->compte;
    }

    public function setCompte(?string $compte): static
    {
        $this->compte = $compte;

        return $this;
    }

    public function __toString()
    {
        return $this->getRaisonSociale() ?? "";
    }
}
