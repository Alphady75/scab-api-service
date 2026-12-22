<?php

namespace App\Enum;

enum EngagementNatureDepense: string
{
    case A_DETERMINER = 'A déterminer';

    public static function choices(): array
    {
        return [
            'A déterminer' => self::A_DETERMINER,
        ];
    }
}
