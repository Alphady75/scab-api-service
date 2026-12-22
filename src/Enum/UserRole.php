<?php

namespace App\Enum;

enum UserRole: string
{

    case CHEF_PERSONNEL = 'ROLE_CP';

    case CONTROLEUR_GESTION = 'ROLE_CG';

    case DFC = 'ROLE_DFC';

    case DGA = 'ROLE_DGA';

    case CHEF_COMPTABLE = 'ROLE_CC';

    public static function choices(): array
    {
        return [
            'ROLE_CP' => self::CHEF_PERSONNEL,
            'ROLE_CG' => self::CONTROLEUR_GESTION,
            'ROLE_DFC' => self::DGA,
            'ROLE_DGA' => self::DFC,
            'ROLE_CC' => self::CHEF_COMPTABLE
        ];
    }
}
