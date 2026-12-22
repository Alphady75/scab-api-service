<?php

namespace App\DTO\User;

use Symfony\Component\Validator\Constraints as Assert;

class ValidateurDTO
{
    #[Assert\NotBlank(message: 'Le validateur est obligatoire')]
    public int $user_id;

    public ?int $delegate_to_id;

    public ?string $signature = null;
}
