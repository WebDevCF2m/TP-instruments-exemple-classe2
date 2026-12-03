<?php

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Entity\Category;
use App\Factory\CategoryFactory;
use App\Factory\ProductFactory;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Requêtes du catalogue contre la base de test (app_test).
 */
final class CatalogueRepositoryTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();
    }

    public function testFindActiveByCategorySurRacineRenvoieLesProduitsActifsDesSousCategories(): void
    {
        $racine = CategoryFactory::createOne(['name' => 'Saxophones', 'slug' => 'saxophones']);
        $alto = CategoryFactory::createOne(['name' => 'Alto', 'slug' => 'alto', 'parent' => $racine]);
        $tenor = CategoryFactory::createOne(['name' => 'Tenor', 'slug' => 'tenor', 'parent' => $racine]);
        $clarinette = CategoryFactory::createOne(['name' => 'Clarinettes', 'slug' => 'clarinettes']);

        $actifAlto = ProductFactory::createOne(['category' => $alto]);
        $actifTenor = ProductFactory::createOne(['category' => $tenor]);
        ProductFactory::createOne(['category' => $alto, 'active' => false]);
        ProductFactory::createOne(['category' => $clarinette]);

        $resultat = self::getContainer()->get(ProductRepository::class)->findActiveByCategory($racine);

        $ids = array_map(static fn ($p) => (string) $p->getId(), $resultat);
        self::assertCount(2, $resultat, 'Seuls les produits actifs des sous-catégories sont attendus.');
        self::assertContains((string) $actifAlto->getId(), $ids);
        self::assertContains((string) $actifTenor->getId(), $ids);
    }

    public function testFindActiveByCategorySurFeuilleExclutLesInactifs(): void
    {
        $racine = CategoryFactory::createOne(['name' => 'Saxophones', 'slug' => 'saxophones']);
        $alto = CategoryFactory::createOne(['name' => 'Alto', 'slug' => 'alto', 'parent' => $racine]);
        ProductFactory::createOne(['category' => $alto]);
        ProductFactory::createOne(['category' => $alto, 'active' => false]);

        $resultat = self::getContainer()->get(ProductRepository::class)->findActiveByCategory($alto);

        self::assertCount(1, $resultat, 'Le produit inactif ne doit pas apparaître.');
    }

    public function testFindRootsWithChildrenRenvoieLesRacinesTrieesAvecLeursEnfants(): void
    {
        $b = CategoryFactory::createOne(['name' => 'Clarinettes', 'slug' => 'clarinettes', 'position' => 2]);
        $a = CategoryFactory::createOne(['name' => 'Saxophones', 'slug' => 'saxophones', 'position' => 1]);
        CategoryFactory::createOne(['name' => 'Alto', 'slug' => 'alto', 'parent' => $a, 'position' => 1]);
        CategoryFactory::createOne(['name' => 'Soprano', 'slug' => 'soprano', 'parent' => $a, 'position' => 2]);

        $racines = self::getContainer()->get(CategoryRepository::class)->findRootsWithChildren();

        self::assertCount(2, $racines, 'Seules les racines sont renvoyées.');
        self::assertSame('Saxophones', $racines[0]->getName(), 'Tri par position croissante.');
        self::assertSame('Clarinettes', $racines[1]->getName());
        self::assertContainsOnlyInstancesOf(Category::class, $racines);
        self::assertSame(['Alto', 'Soprano'], array_map(static fn (Category $c) => $c->getName(), $racines[0]->getChildren()->toArray()));
        self::assertTrue($racines[1]->getChildren()->isEmpty());
        self::assertNotNull($b);
    }
}
