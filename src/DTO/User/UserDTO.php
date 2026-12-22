<?php

namespace App\DTO\User;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Type;

class UserDTO
{
    #[Assert\NotNull]
    #[Assert\NotBlank(message: 'Le service est obligatoire')]
    public int $service_id;

    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $nom;

    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $prenom;

    #[Assert\NotBlank(message: 'Le username est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $username;

    #[Assert\NotBlank(message: 'Le statut est obligatoire')]
    #[Assert\Length(min: 2)]
    public string $statut;

    #[Assert\Valid]
    #[Type('array<App\DTO\User\UserPermissionDTO>')]
    public array $permissions = [];

    public int $groupe_id;

    public int $role_id;

    #[Assert\Email(message: "L'adresse e-mail n'est pas valide")]
    public ?string $email = null;

    public ?string $telephone = null;
}
