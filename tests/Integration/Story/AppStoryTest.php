<?php

declare(strict_types=1);

namespace App\Tests\Integration\Story;

use App\Entity\Category;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Story\AppStory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * La story de démo respecte les invariants du modèle (ADR 0001).
 */
final class AppStoryTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        AppStory::load();
    }

    public function testArborescenceDeCategoriesConformeALAdr(): void
    {
        $racines = $this->em->getRepository(Category::class)->findBy(['parent' => null], ['position' => 'ASC']);

        self::assertSame(['Clarinettes', 'Saxophones', 'Accessoires'], array_map(static fn (Category $c) => $c->getName(), $racines), 'Les 3 racines doivent être triées par position.');
        self::assertSame(['Sib', 'La', 'Basses'], array_map(static fn (Category $c) => $c->getName(), $racines[0]->getChildren()->toArray()));
        self::assertSame(['Soprano', 'Alto', 'Ténor', 'Baryton'], array_map(static fn (Category $c) => $c->getName(), $racines[1]->getChildren()->toArray()));
        self::assertSame(['Becs', 'Anches', 'Ligatures', 'Étuis', 'Entretien'], array_map(static fn (Category $c) => $c->getName(), $racines[2]->getChildren()->toArray()));
        self::assertSame(15, $this->em->getRepository(Category::class)->count([]), '3 racines + 12 sous-catégories.');
    }

    public function testLesSlugsDesSousCategoriesSontPrefixesParceluiDuParent(): void
    {
        $alto = $this->em->getRepository(Category::class)->findOneBy(['slug' => 'saxophones-alto']);

        self::assertNotNull($alto, 'Le slug « saxophones-alto » est attendu.');
        self::assertSame('saxophones', $alto->getParent()?->getSlug());
        self::assertNotNull($this->em->getRepository(Category::class)->findOneBy(['slug' => 'saxophones-tenor']), 'Les accents sont retirés du slug.');
    }

    public function testLesProduitsSontRattachesUniquementAuxFeuilles(): void
    {
        $produits = $this->em->getRepository(Product::class)->findAll();

        self::assertGreaterThanOrEqual(40, \count($produits));
        self::assertLessThanOrEqual(60, \count($produits));
        foreach ($produits as $produit) {
            self::assertTrue($produit->getCategory()?->isLeaf(), sprintf('« %s » ne doit pas être sur une catégorie racine.', $produit->getName()));
        }
    }

    public function testLeCatalogueContientDesProduitsInactifsSansImageEtDesPiecesUniquesVintage(): void
    {
        $produits = $this->em->getRepository(Product::class)->findAll();

        self::assertNotEmpty(array_filter($produits, static fn (Product $p) => !$p->isActive()), 'Des produits inactifs sont attendus.');
        self::assertNotEmpty(array_filter($produits, static fn (Product $p) => null === $p->getImageFilename()), 'Des produits sans image sont attendus.');
        foreach ($produits as $produit) {
            if ('vintage' === $produit->getItemCondition()->value && $produit->isActive()) {
                self::assertSame(1, $produit->getStock(), sprintf('« %s » est une pièce unique de collection.', $produit->getName()));
                self::assertLessThan(1990, $produit->getManufactureYear(), 'Un produit vintage est un instrument ancien.');
            }
        }
    }

    public function testLesImagesDeDemoSontCopieesDansLesUploads(): void
    {
        foreach ($this->em->getRepository(Product::class)->findAll() as $produit) {
            if (null !== $produit->getImageFilename()) {
                self::assertFileExists(self::getContainer()->getParameter('kernel.project_dir').'/public/uploads/products/'.$produit->getImageFilename());
            }
        }
    }

    public function testComptesDeDemoEtCommandesAuStatutPanier(): void
    {
        $admin = $this->em->getRepository(User::class)->findOneBy(['email' => AppStory::EMAIL_ADMIN]);
        $client = $this->em->getRepository(User::class)->findOneBy(['email' => AppStory::EMAIL_CLIENT]);

        self::assertContains('ROLE_ADMIN', $admin?->getRoles() ?? []);
        self::assertNotContains('ROLE_ADMIN', $client?->getRoles() ?? ['ROLE_ADMIN']);
        self::assertStringStartsWith('$', $client->getPassword(), 'Le mot de passe doit être haché.');

        $commandes = $this->em->getRepository(Order::class)->findAll();
        self::assertNotEmpty($commandes);
        foreach ($commandes as $commande) {
            self::assertSame(OrderStatus::Cart, $commande->getStatus(), 'Les commandes de démo sont des paniers.');
            self::assertNotEmpty($commande->getItems());
        }
    }

    public function testToutesLesEntitesDeLaStorySontValides(): void
    {
        $validateur = self::getContainer()->get(ValidatorInterface::class);

        foreach ([Category::class, Product::class, User::class, Order::class] as $classe) {
            foreach ($this->em->getRepository($classe)->findAll() as $entite) {
                $violations = $validateur->validate($entite);
                self::assertCount(0, $violations, sprintf('%s invalide : %s', $classe, (string) $violations));
            }
        }
    }
}
