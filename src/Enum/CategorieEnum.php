<?php

namespace App\Enum;

enum CategorieEnum: string
{
    case SORTIE_CAISSE = 'Sortie de caisse';

    public static function choices(): array
    {
        return [
            'Sortie de caisse' => self::SORTIE_CAISSE
        ];
    }
}
