<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Menu des catégories (familles et sous-catégories), chargé en une seule requête.
 */
#[AsTwigComponent]
final class MenuCategories
{
    public function __construct(
        private readonly CategoryRepository $categories,
    ) {
    }

    /**
     * @return list<Category>
     */
    public function getRacines(): array
    {
        return $this->categories->findRootsWithChildren();
    }
}
