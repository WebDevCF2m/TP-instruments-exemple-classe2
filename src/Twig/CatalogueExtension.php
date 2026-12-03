<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Product;
use App\Enum\ProductCondition;
use App\Service\PrixFormatter;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Aides d'affichage du catalogue : prix en euros et libellé de disponibilité.
 */
final readonly class CatalogueExtension
{
    public function __construct(
        private PrixFormatter $prixFormatter,
    ) {
    }

    #[AsTwigFilter('prix')]
    public function prix(int $centimes): string
    {
        return $this->prixFormatter->formater($centimes);
    }

    /**
     * « Rupture », « Pièce unique » (exemplaire unique d'occasion ou de collection) ou « En stock ».
     */
    #[AsTwigFunction('libelle_stock')]
    public function libelleStock(Product $produit): string
    {
        if ($produit->getStock() <= 0) {
            return 'Rupture';
        }

        if (1 === $produit->getStock() && ProductCondition::New !== $produit->getItemCondition()) {
            return 'Pièce unique';
        }

        return 'En stock';
    }
}
