<?php

namespace App\Enum;

enum AnneeStatut: string
{

    case EN_COURS = 'En cours';

    case TERMINER = 'Terminé';

    public static function choices(): array
    {
        return [
            'En cours' => self::EN_COURS,
            'Terminé' => self::TERMINER,
        ];
    }
}
