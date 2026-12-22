<?php

namespace App\DTO\Engagement;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Type;

class EngagementDTO
{
    #[Assert\NotBlank(message: 'La date est obligatoire')]
    #[Assert\NotNull]
    public string $date;

    #[Assert\NotBlank(message: "L'année d'exercice est obligatoire")]
    #[Assert\NotNull]
    public int $annee_id;

    #[Assert\NotBlank(message: 'Le titre est obligatoire')]
    #[Assert\NotNull]
    public string $name;

    #[Assert\NotBlank(message: 'Le service est obligatoire')]
    #[Assert\NotNull]
    public int $service_id;

    public ?int $service_consommateur_id = null;

    #[Assert\NotBlank(message: 'Le fournisseur est obligatoire')]
    #[Assert\NotNull]
    public int $fournisseur_id;

    public ?int $contrat_id = null;

    #[Assert\NotBlank(message: 'La nature de dépenses est obligatoire')]
    #[Assert\NotNull]
    public string $nature_depense;

    #[Assert\NotBlank(message: 'La nature est obligatoire')]
    #[Assert\NotNull]
    public string $nature;

    #[Assert\NotBlank(message: "La date d'affectation Bugdetaire début est obligatoire")]
    #[Assert\NotNull]
    public string $afb_debut;

    #[Assert\NotBlank(message: "La date d'affectation Bugdetaire fin est obligatoire")]
    #[Assert\NotNull]
    public string $afb_fin;

    #[Assert\NotBlank(message: 'La devise est obligatoire')]
    #[Assert\NotNull]
    public int $devise_id;

    #[Assert\Valid]
    #[Type('array<App\DTO\Engagement\DetailsDTO>')]
    public array $details = [];

    public ?int $reste_consomme;

    public ?string $description = null;

    public ?string $dossier = null;

    public ?float $change = null;

    public ?string $categorie_comptable = null;
}
