<?php

namespace App\DTO\Article;

use Symfony\Component\Validator\Constraints as Assert;

class ArticleDTO
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $name;

    #[Assert\NotBlank(message: "Le prix d'achat est obligatoire")]
    #[Assert\Length(min: 2)]
    public int $prix;
    
    public string $code = "";

    public string $uniteVente = "";

    public string $quantite = "";

    public int $famille_id;

    public int $fournisseur_id;

    public int $devise_id;

    public ?string $description = "";
}
