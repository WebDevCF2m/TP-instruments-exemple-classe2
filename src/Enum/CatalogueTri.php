<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Critères de tri du catalogue (valeurs utilisées dans l'URL : ?tri=prix_asc).
 */
enum CatalogueTri: string
{
    case Nouveautes = 'nouveautes';
    case PrixCroissant = 'prix_asc';
    case PrixDecroissant = 'prix_desc';

    public function libelle(): string
    {
        return match ($this) {
            self::Nouveautes => 'Nouveautés',
            self::PrixCroissant => 'Prix croissant',
            self::PrixDecroissant => 'Prix décroissant',
        };
    }
}
