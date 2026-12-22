<?php

namespace App\Enum;

enum NotificationType: string
{

    case DEMANDE = 'Demande';

    case ENGAGEMENT = 'Engagement';

    public static function choices(): array
    {
        return [
            'Demande' => self::DEMANDE,
            'Engagement' => self::ENGAGEMENT,
        ];
    }
}
