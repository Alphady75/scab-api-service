<?php

namespace App\Enum;

enum EngagementNature: string
{
    case CHARGE = 'Charge';

    case PRODUIT = 'Produit';

    public static function choices(): array
    {
        return [
            'Charge' => self::CHARGE,
            'Produit' => self::PRODUIT
        ];
    }
}
