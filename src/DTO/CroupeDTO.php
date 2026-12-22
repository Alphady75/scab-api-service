<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class CroupeDTO
{
    #[Assert\NotBlank(message: 'La désignation est obligatoire')]
    #[Assert\Length(
        min: 3,
        minMessage: 'La désignation doit contenir au moins {{ limit }} caractères'
    )]
    public string $name;

    public ?string $description = null;
}
