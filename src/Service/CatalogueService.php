<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\CatalogueFiltre;
use App\Dto\PageProduits;
use App\Entity\Category;
use App\Repository\ProductRepository;

/**
 * Listing du catalogue public : seuls les produits actifs sont renvoyés.
 */
final readonly class CatalogueService
{
    public const PRODUITS_PAR_PAGE = 12;

    public function __construct(
        private ProductRepository $produits,
    ) {
    }

    public function lister(CatalogueFiltre $filtre, ?Category $categorie = null): PageProduits
    {
        $paginateur = $this->produits->paginerActifs($categorie, $filtre->etat, $filtre->tri, $filtre->page, self::PRODUITS_PAR_PAGE);

        return new PageProduits(
            array_values(iterator_to_array($paginateur->getIterator(), false)),
            $filtre->page,
            self::PRODUITS_PAR_PAGE,
            \count($paginateur),
        );
    }
}
