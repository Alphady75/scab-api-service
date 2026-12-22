<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class AnneeDTO
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $name;

    public ?string $statut = null;

    #[Assert\NotBlank(message: 'La date de début est obligatoire')]
    public string $start_at;

    public ?string $objectif = null;
}
