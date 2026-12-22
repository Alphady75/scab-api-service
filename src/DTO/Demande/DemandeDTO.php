<?php

namespace App\DTO\Demande;

use Symfony\Component\Validator\Constraints as Assert;

class DemandeDTO
{
    #[Assert\NotBlank(message: 'La catégorie est obligatoire')]
    public string $categorie;

    #[Assert\NotBlank(message: "L'année est obligatoire")]
    public int $annee_id;

    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    public string $name;

    #[Assert\NotBlank(message: 'Le service est obligatoire')]
    public int $service_id;

    #[Assert\NotBlank(message: 'Le montant est obligatoire')]
    public int $montant;
    
    #[Assert\NotBlank(message: 'La devise est obligatoire')]
    public ?int $devise_id;

    public ?string $auteur = "";

    #[Assert\NotBlank(message: 'La description est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $description;
    
    public ?int $service_consommateur_id = null;

    public ?float $change = null;

    public ?string $piece = "";
}
