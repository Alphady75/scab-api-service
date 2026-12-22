<?php

namespace App\Enum;

enum FournisseurStatut: string
{
    case ACTIF = 'Actif';

    case SUSPENDU = 'Suspendu';

    public static function choices(): array
    {
        return [
            'Actif' => self::ACTIF,
            'Suspendu' => self::SUSPENDU
        ];
    }
}
