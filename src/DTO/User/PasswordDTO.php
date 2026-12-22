<?php

namespace App\DTO\User;

use Symfony\Component\Validator\Constraints as Assert;

class PasswordDTO
{
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire')]
    #[Assert\Length(min: 6)]
    public string $password;
}
