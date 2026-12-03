<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Category;
use App\Entity\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Règles de validation métier (callbacks), sans base de données : pour Category,
 * seul le callback de hiérarchie est évalué (UniqueEntity exige la BDD).
 */
final class ValidationTest extends TestCase
{
    private ValidatorInterface $validateur;

    protected function setUp(): void
    {
        $this->validateur = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    private function categorie(string $nom, ?Category $parent = null): Category
    {
        return (new Category())->setName($nom)->setSlug($nom)->setParent($parent);
    }

    /**
     * @return list<string>
     */
    private function chemins(iterable $violations): array
    {
        return array_values(array_map(
            static fn (ConstraintViolationInterface $v): string => $v->getPropertyPath(),
            iterator_to_array($violations),
        ));
    }

    /**
     * @return list<string>
     */
    private function cheminsCategorie(Category $categorie): array
    {
        return $this->chemins($this->validateur->validate($categorie, new Callback('validateHierarchy')));
    }

    private function produitSurFeuille(?int $annee): Product
    {
        return (new Product())->setCategory($this->categorie('alto'))->setName('Sax')->setPriceInCents(100)->setManufactureYear($annee);
    }

    public function testCategorieASousCategorieValide(): void
    {
        $racine = $this->categorie('saxophones');

        self::assertSame([], $this->cheminsCategorie($this->categorie('alto', $racine)), 'Deux niveaux doivent être acceptés.');
    }

    public function testCategorieATroisNiveauxEstRefusee(): void
    {
        $niveau2 = $this->categorie('alto', $this->categorie('saxophones'));

        self::assertSame(['parent'], $this->cheminsCategorie($this->categorie('selmer', $niveau2)), 'Un troisième niveau doit être refusé.');
    }

    public function testParentDonneAUneCategorieQuiADesEnfantsEstRefuse(): void
    {
        $milieu = $this->categorie('alto');
        $milieu->getChildren()->add($this->categorie('enfant', $milieu));
        $milieu->setParent($this->categorie('saxophones'));

        self::assertContains('parent', $this->cheminsCategorie($milieu), 'Une catégorie ayant des enfants ne peut pas avoir de parent.');
    }

    public function testSousCategorieSousUneCategorieQuiAUnProduitEstRefusee(): void
    {
        $racine = $this->categorie('accessoires');
        $racine->getProducts()->add(new Product());

        self::assertSame(['parent'], $this->cheminsCategorie($this->categorie('anches', $racine)), 'Un parent contenant des produits ne peut pas avoir de sous-catégorie.');
    }

    public function testProduitSurCategorieRacineNonFeuilleEstRefuse(): void
    {
        $racine = $this->categorie('saxophones');
        $racine->getChildren()->add($this->categorie('alto', $racine));
        $produit = (new Product())->setCategory($racine)->setName('Sax')->setPriceInCents(100);

        self::assertContains('category', $this->chemins($this->validateur->validate($produit)), 'Un produit ne peut pas être rattaché à une catégorie ayant des sous-catégories.');
    }

    public function testProduitSurFeuilleAvecAnneeValideEstAccepte(): void
    {
        self::assertCount(0, $this->validateur->validate($this->produitSurFeuille(1950)), 'Un produit valide ne doit produire aucune violation.');
    }

    #[DataProvider('anneesInvalides')]
    public function testAnneeDeFabricationHorsBornesEstRefusee(int $annee): void
    {
        self::assertContains('manufactureYear', $this->chemins($this->validateur->validate($this->produitSurFeuille($annee))), "L'année $annee doit être refusée.");
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function anneesInvalides(): iterable
    {
        yield 'avant 1800' => [1799];
        yield 'dans le futur' => [(int) date('Y') + 1];
    }

    public function testAnneeDeFabricationAuxBornesEstAcceptee(): void
    {
        foreach ([1800, (int) date('Y')] as $annee) {
            self::assertCount(0, $this->validateur->validate($this->produitSurFeuille($annee)), "L'année $annee doit être acceptée.");
        }
    }
}
