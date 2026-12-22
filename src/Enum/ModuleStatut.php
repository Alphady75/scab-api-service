<?php

namespace App\Enum;

enum ModuleStatut: string
{
    case ACTIF = 'Actif';

    case INACTIF = 'Inactif';

    public static function choices(bool $isPersonne): array
    {
        return [
            'Actif' => self::ACTIF,
            'Inactif' => self::INACTIF
        ];
    }
}
