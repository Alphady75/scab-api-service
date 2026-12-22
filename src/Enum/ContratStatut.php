<?php

namespace App\Enum;

enum ContratStatut: string
{
    case BROUILLON = 'Brouillon';

    case ACTIF = 'Actif';

    case EXPIRER = 'Expiré';

    case RESILIER = 'Résilié';

    public static function choices(): array
    {
        return [
            'Brouillon' => self::BROUILLON,
            'Actif' => self::ACTIF,
            'Expiré' => self::EXPIRER,
            'Résilié' => self::RESILIER,
        ];
    }
}
