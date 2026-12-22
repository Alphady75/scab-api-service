<?php

namespace App\DTO\Demande;

use Symfony\Component\Validator\Constraints as Assert;

class ValidationDTO
{    
    public ?string $description = "";

    #[Assert\NotBlank(message: "Le statut est obligatoire")]
    public string $statut;

    #[Assert\NotBlank(message: "L'étape est obligatoire")]
    public int $step_id;
}
