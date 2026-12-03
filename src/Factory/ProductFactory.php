<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Product;
use App\Enum\ProductCondition;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Fabrique de produits. Montants en centimes (int) : aucun flottant.
 * Par défaut : un produit neuf, actif, d'une marque réelle du domaine, sans image.
 *
 * @extends PersistentObjectFactory<Product>
 */
final class ProductFactory extends PersistentObjectFactory
{
    /** Marques réelles du domaine (clarinettes, saxophones, becs, anches). */
    private const MARQUES = [
        'Buffet Crampon', 'Selmer Paris', 'Yamaha', 'Yanagisawa', 'Vandoren',
        'Rico', "D'Addario", 'Conn', 'King', 'Leblanc',
    ];

    public static function class(): string
    {
        return Product::class;
    }

    /**
     * Rend le produit inactif (retiré de la vente).
     */
    public function inactif(): static
    {
        return $this->with(['active' => false]);
    }

    /**
     * Pièce de collection : état vintage, année ancienne, exemplaire unique.
     */
    public function vintage(?int $annee = null): static
    {
        return $this->with([
            'itemCondition' => ProductCondition::Vintage,
            'manufactureYear' => $annee ?? self::faker()->numberBetween(1920, 1975),
            'stock' => 1,
        ]);
    }

    protected function defaults(): array|callable
    {
        $marque = self::faker()->randomElement(self::MARQUES);

        return [
            'category' => CategoryFactory::new(),
            'brand' => $marque,
            'name' => $marque.' modèle '.self::faker()->unique()->numerify('######'),
            'description' => self::faker()->sentence(14),
            'itemCondition' => ProductCondition::New,
            'manufactureYear' => null,
            'priceInCents' => self::faker()->numberBetween(500, 300000),
            'stock' => self::faker()->numberBetween(1, 10),
            'active' => true,
        ];
    }

    protected function initialize(): static
    {
        // Slug cosmétique dérivé du nom, sauf s'il est fourni explicitement.
        return $this->afterInstantiate(static function (Product $produit): void {
            if ('' === $produit->getSlug()) {
                $produit->setSlug(substr((string) (new AsciiSlugger('fr'))->slug($produit->getName())->lower(), 0, 180));
            }
        });
    }
}
