<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\CatalogueTri;
use App\Enum\ProductCondition;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Paramètres de liste du catalogue lus dans l'URL (?page=2&tri=prix_asc&etat=vintage).
 * Une valeur invalide (tri inconnu, page négative…) provoque une réponse 404.
 */
final readonly class CatalogueFiltre
{
    public function __construct(
        #[Assert\Positive(message: 'Le numéro de page doit être strictement positif.')]
        public int $page = 1,
        public CatalogueTri $tri = CatalogueTri::Nouveautes,
        public ?ProductCondition $etat = null,
    ) {
    }
}
