<?php

namespace App\DTO\Fournisseur;

use Symfony\Component\Validator\Constraints as Assert;

class FournisseurDTO
{
    #[Assert\NotBlank(message: 'La désignation est obligatoire')]
    #[Assert\NotNull]
    public string $raison_sociale;

    #[Assert\NotBlank(message: 'Le type est obligatoire')]
    #[Assert\NotNull]
    public ?string $type = null;

    public ?string $pays = null;
    public ?string $ville = null;
    public ?string $email = null;
    public ?string $telephone = null;
    public ?string $fax = null;
    public ?string $statut = null;
    public ?string $adresse1 = null;
    public ?string $adresse2 = null;
    public ?string $adresse3 = null;
    public ?string $description = null;
}
