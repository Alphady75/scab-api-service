<?php

namespace App\Enum;

enum UserStatut: string
{
    case ACTIF = 'Actif';

    case INACTIF = 'Inactif';

    public static function choices(bool $isPersonne): array
    {
        if ($isPersonne) {
            return [
                'Actif' => self::ACTIF,
                'Inactif' => self::INACTIF
            ];
        }

        return [
            'Actif' => self::ACTIF,
            'Inactif' => self::INACTIF
        ];
    }
}
