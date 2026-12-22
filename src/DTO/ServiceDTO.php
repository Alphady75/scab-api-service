<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class ServiceDTO
{
    #[Assert\NotBlank(message: 'La désignation est obligatoire')]
    #[Assert\Length(
        min: 3,
        minMessage: 'La désignation doit contenir au moins {{ limit }} caractères'
    )]
    public string $name;

    #[Assert\NotBlank(message: "L'identifiant du département est obligatoire")]
    #[Assert\NotNull]
    public int $departement_id;

    public int $famille_id;

    #[Assert\NotBlank(message: "Le responsable est obligatoire")]
    #[Assert\NotNull]
    public int $responsable_id;

    public ?string $description = "";
}
