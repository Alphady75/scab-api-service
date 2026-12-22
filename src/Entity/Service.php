<?php

namespace App\Entity;

use App\Entity\Traits\Timestamp;
use App\Repository\ServiceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ServiceRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Service
{
    use Timestamp;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([
        'service:read',
        'user:read',
        'departement:read',
        'demande:read',
        'engagement:read',
        'validation:read',
        'categorie:read'
    ])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups([
        'service:read',
        'user:read',
        'demande:read',
        'departement:read',
        'categorie:read',
        'validation:read',
        'engagement:read'
    ])]
    private ?string $code = null;

    #[ORM\Column(length: 255)]
    #[Groups([
        'service:read',
        'user:read',
        'departement:read',
        'demande:read',
        'categorie:read',
        'validation:read',
        'engagement:read'
    ])]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'service:read',
        'user:read',
        'departement:read',
        'categorie:read'
    ])]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'services')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['service:read'])]
    private ?Departement $departement = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'service')]
    #[Groups(['service:read'])]
    private Collection $users;

    #[ORM\ManyToOne(inversedBy: 'services')]
    #[JoinColumn(onDelete: 'CASCADE')]
    #[Groups(['service:read', 'departement:read'])]
    private ?User $responsable = null;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(targetEntity: Engagement::class, mappedBy: 'service')]
    private Collection $engagements;

    /**
     * @var Collection<int, Demande>
     */
    #[ORM\OneToMany(targetEntity: Demande::class, mappedBy: 'service')]
    private Collection $demandes;

    /**
     * @var Collection<int, Engagement>
     */
    #[ORM\OneToMany(targetEntity: Engagement::class, mappedBy: 'serviceConsommateur')]
    private Collection $serconsoengagements;

    /**
     * @var Collection<int, Demande>
     */
    #[ORM\OneToMany(targetEntity: Demande::class, mappedBy: 'serviceConsommateur')]
    private Collection $consDemandes;

    public function __construct()
    {
        $this->users = new ArrayCollection();
        $this->engagements = new ArrayCollection();
        $this->demandes = new ArrayCollection();
        $this->serconsoengagements = new ArrayCollection();
        $this->consDemandes = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDepartement(): ?Departement
    {
        return $this->departement;
    }

    public function setDepartement(?Departement $departement): static
    {
        $this->departement = $departement;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->setService($this);
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            // set the owning side to null (unless already changed)
            if ($user->getService() === $this) {
                $user->setService(null);
            }
        }

        return $this;
    }

    public function getResponsable(): ?User
    {
        return $this->responsable;
    }

    public function setResponsable(?User $responsable): static
    {
        $this->responsable = $responsable;

        return $this;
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
            $engagement->setService($this);
        }

        return $this;
    }

    public function removeEngagement(Engagement $engagement): static
    {
        if ($this->engagements->removeElement($engagement)) {
            // set the owning side to null (unless already changed)
            if ($engagement->getService() === $this) {
                $engagement->setService(null);
            }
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
            $demande->setService($this);
        }

        return $this;
    }

    public function removeDemande(Demande $demande): static
    {
        if ($this->demandes->removeElement($demande)) {
            // set the owning side to null (unless already changed)
            if ($demande->getService() === $this) {
                $demande->setService(null);
            }
        }

        return $this;
    }

    public function __toString()
    {
        return $this->getName() ?? "";
    }

    /**
     * @return Collection<int, Engagement>
     */
    public function getSerconsoengagements(): Collection
    {
        return $this->serconsoengagements;
    }

    public function addSerconsoengagement(Engagement $serconsoengagement): static
    {
        if (!$this->serconsoengagements->contains($serconsoengagement)) {
            $this->serconsoengagements->add($serconsoengagement);
            $serconsoengagement->setServiceConsommateur($this);
        }

        return $this;
    }

    public function removeSerconsoengagement(Engagement $serconsoengagement): static
    {
        if ($this->serconsoengagements->removeElement($serconsoengagement)) {
            // set the owning side to null (unless already changed)
            if ($serconsoengagement->getServiceConsommateur() === $this) {
                $serconsoengagement->setServiceConsommateur(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Demande>
     */
    public function getConsDemandes(): Collection
    {
        return $this->consDemandes;
    }

    public function addConsDemande(Demande $consDemande): static
    {
        if (!$this->consDemandes->contains($consDemande)) {
            $this->consDemandes->add($consDemande);
            $consDemande->setServiceConsommateur($this);
        }

        return $this;
    }

    public function removeConsDemande(Demande $consDemande): static
    {
        if ($this->consDemandes->removeElement($consDemande)) {
            // set the owning side to null (unless already changed)
            if ($consDemande->getServiceConsommateur() === $this) {
                $consDemande->setServiceConsommateur(null);
            }
        }

        return $this;
    }
}
