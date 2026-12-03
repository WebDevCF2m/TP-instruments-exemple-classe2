<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Product;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Fabrique minimale de produits (prix en centimes, entier). L'étape 5 l'enrichira.
 *
 * @extends PersistentObjectFactory<Product>
 */
final class ProductFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Product::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'category' => CategoryFactory::new(),
            'name' => 'Produit '.self::faker()->unique()->numerify('######'),
            'slug' => 'produit-'.self::faker()->unique()->numerify('######'),
            'priceInCents' => 19900,
            'stock' => 5,
            'active' => true,
        ];
    }
}
