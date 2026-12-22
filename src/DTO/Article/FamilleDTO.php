<?php

namespace App\DTO\Article;

use Symfony\Component\Validator\Constraints as Assert;

class FamilleDTO
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $name;

    public ?string $description = null;
}
