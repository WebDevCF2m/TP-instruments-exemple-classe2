<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Category;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Fabrique de catégories (hiérarchie de 2 niveaux : racine › sous-catégorie).
 *
 * @extends PersistentObjectFactory<Category>
 */
final class CategoryFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Category::class;
    }

    /**
     * Crée une catégorie racine (slug = nom slugifié).
     */
    public static function racine(string $nom, int $position, ?string $description = null): Category
    {
        return self::createOne([
            'name' => $nom,
            'slug' => self::slugifier($nom),
            'description' => $description,
            'position' => $position,
        ]);
    }

    /**
     * Crée une sous-catégorie dont le slug est préfixé par celui du parent (« saxophones-alto »).
     */
    public static function sousCategorie(Category $parent, string $nom, int $position, ?string $description = null): Category
    {
        return self::createOne([
            'parent' => $parent,
            'name' => $nom,
            'slug' => $parent->getSlug().'-'.self::slugifier($nom),
            'description' => $description,
            'position' => $position,
        ]);
    }

    protected function defaults(): array|callable
    {
        return [
            'name' => 'Categorie '.self::faker()->unique()->numerify('######'),
            'slug' => 'categorie-'.self::faker()->unique()->numerify('######'),
            'description' => null,
            'position' => 0,
        ];
    }

    private static function slugifier(string $texte): string
    {
        return (string) (new AsciiSlugger('fr'))->slug($texte)->lower();
    }
}
