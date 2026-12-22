<?php

namespace App\Enum;

enum NextStepEnum: string
{
    case DFC = "CG";
    case CG = "DGA";
    case DGA = "CC";
    case CC = "DFC";

    public static function getNextStep(string $currentStep): ?self
    {
        return match ($currentStep) {
            'DFC' => self::DFC,
            'CG' => self::CG,
            'DGA' => self::DGA,
            'CC' => self::CC,
            default => null,
        };
    }
}
