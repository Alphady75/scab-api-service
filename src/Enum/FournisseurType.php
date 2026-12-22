<?php

namespace App\Enum;

enum FournisseurType: string
{
    case LOCAL = 'Local';

    case INTERNATIONAL = 'International';

    public static function choices(): array
    {
        return [
            'Local' => self::LOCAL,
            'International' => self::INTERNATIONAL
        ];
    }
}
