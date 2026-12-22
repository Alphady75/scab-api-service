<?php

namespace App\Enum;

enum EngagementStatut: string
{
    case BROUILLON = 'Brouillon';

    case EN_ATTENTE = 'En attente de validation';

    case EN_COURS = 'En cours de validation';

    case A_COMPLETER = 'À compléter';

    case VALIDER = 'Validé(e)';

    case REJETER = 'Rejeté(e)';

    case ANNULER = 'Annulé(e)';

    public static function choices(): array
    {
        return [
            'Brouillon' => self::BROUILLON,
            'En attente de validation' => self::EN_ATTENTE,
            'En cours de validation' => self::EN_COURS,
            'À compléter' => self::A_COMPLETER,
            'Validé(e)' => self::VALIDER,
            'Annulé(e)' => self::ANNULER,
            'Rejeté(e)' => self::REJETER,
        ];
    }
}
