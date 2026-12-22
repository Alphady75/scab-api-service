<?php

namespace App\DTO\Fournisseur;

use Symfony\Component\Validator\Constraints as Assert;

class ContratDTO
{
    #[Assert\NotBlank(message: 'La référence est obligatoire')]
    #[Assert\NotNull]
    public string $reference;

    #[Assert\NotBlank(message: 'La référence est obligatoire')]
    #[Assert\NotNull]
    public string $objet;

    public int $montant;

    #[Assert\NotBlank(message: 'La date de début est obligatoire')]
    #[Assert\NotNull]
    public string $date_debut;

    #[Assert\NotBlank(message: 'La date de fin est obligatoire')]
    #[Assert\NotNull]
    public string $date_fin;

    #[Assert\NotBlank(message: 'Le statut est obligatoire')]
    #[Assert\NotNull]
    public string $statut;

    #[Assert\NotBlank(message: 'Le fournisseur est obligatoire')]
    #[Assert\NotNull]
    public int $fournisseur_id;

    public ?string $document = "";
}
