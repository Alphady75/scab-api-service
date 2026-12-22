<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class NotificationDTO
{
    #[Assert\NotNull(message: 'Le statut de lecture est obligatoire')]
    #[Assert\Type(type: 'bool', message: 'is_read doit être un booléen (true ou false)')]
    public bool $is_read;
}
