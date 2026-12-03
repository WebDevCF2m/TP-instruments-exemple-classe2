<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Category;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Fabrique minimale de catégories (l'étape 5 l'enrichira avec le catalogue réaliste).
 *
 * @extends PersistentObjectFactory<Category>
 */
final class CategoryFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Category::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'name' => 'Categorie '.self::faker()->unique()->numerify('######'),
            'slug' => 'categorie-'.self::faker()->unique()->numerify('######'),
            'position' => 0,
        ];
    }
}
