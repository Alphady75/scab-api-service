<?php

namespace App\DTO\User;

use Symfony\Component\Validator\Constraints as Assert;

class UserPermissionDTO
{
    #[Assert\NotBlank(message: 'La désignation est obligatoire')]
    #[Assert\Length(
        min: 3,
        minMessage: 'La désignation doit contenir au moins {{ limit }} caractères'
    )]
    public string $name;

    #[Assert\NotBlank(message: 'Le statut est obligatoire')]
    public string $statut;

    public ?string $description = null;
}
