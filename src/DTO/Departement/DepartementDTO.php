<?php

namespace App\DTO\Departement;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Type;

class DepartementDTO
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

    #[Assert\Valid]
    #[Type('array<App\DTO\Departement\DepartementServiceDTO>')]
    public array $services = [];
}
