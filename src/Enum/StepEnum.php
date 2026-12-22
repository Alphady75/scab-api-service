<?php

namespace App\Enum;

enum StepEnum: string
{

    case DFC = 'DFC';

    case CG = 'CG';

    case DGA = 'DGA';

    case CC = 'CC';

    public static function choices(): array
    {
        return [
            'DFC' => self::DFC,
            'CG' => self::CG,
            'DGA' => self::DGA,
            'CC' => self::CC,
        ];
    }
}
