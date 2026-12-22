<?php

namespace App\DTO\Departement;

use Symfony\Component\Validator\Constraints as Assert;

class DepartementServiceDTO
{
    #[Assert\NotBlank(message: 'La désignation est obligatoire')]
    #[Assert\Length(
        min: 3,
        minMessage: 'La désignation doit contenir au moins {{ limit }} caractères'
    )]
    public string $name;

    public ?string $description = null;

    #[Assert\NotBlank(message: "Le responsable est obligatoire")]
    #[Assert\NotNull]
    public int $responsable_id;

    #[Assert\NotBlank(message: "L'ID du service est obligatoire")]
    #[Assert\NotNull]
    public int $service_id;
}
