<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Product;

/**
 * Une page de résultats du catalogue.
 */
final readonly class PageProduits
{
    /**
     * @param list<Product> $produits
     */
    public function __construct(
        public array $produits,
        public int $page,
        public int $parPage,
        public int $total,
    ) {
    }

    public function nombreDePages(): int
    {
        return max(1, (int) ceil($this->total / $this->parPage));
    }

    /**
     * Vrai si la page demandée dépasse la dernière page (la page 1 reste valide même vide).
     */
    public function estHorsBornes(): bool
    {
        return $this->page > $this->nombreDePages();
    }
}
