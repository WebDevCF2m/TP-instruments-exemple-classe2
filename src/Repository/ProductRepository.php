<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Product;
use App\Enum\CatalogueTri;
use App\Enum\ProductCondition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Produit actif avec sa catégorie et la catégorie parente chargées dans la même requête.
     *
     * Les relations sont volontairement jointes et sélectionnées : sinon Doctrine crée des objets « paresseux »
     * (lazy) dont l'identifiant est un objet Uuid ; le menu des catégories, chargé ensuite, hydrate les mêmes
     * catégories et l'accesseur de propriété en lecture seule de l'ORM lève « Attempting to change readonly
     * property Category::$id » (comparaison d'objets Uuid par identité).
     */
    public function findActiveWithCategory(string $id): ?Product
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->leftJoin('c.parent', 'cp')
            ->addSelect('c', 'cp')
            ->where('p.id = :id')
            ->andWhere('p.active = true')
            ->setParameter('id', Uuid::fromString($id), UuidType::NAME)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Derniers produits actifs (les plus récents d'abord), éventuellement limités à un état.
     *
     * @return list<Product>
     */
    public function findLatestActive(int $limite, ?ProductCondition $etat = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->leftJoin('c.parent', 'cp')
            ->addSelect('c', 'cp')
            ->where('p.active = true')
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limite);

        if (null !== $etat) {
            $qb->andWhere('p.itemCondition = :etat')->setParameter('etat', $etat);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Page de produits actifs (catalogue public) : filtre optionnel par catégorie (famille ou
     * sous-catégorie) et par état, avec tri. Pas de jointure sur collection : le Paginator reste simple.
     */
    public function paginerActifs(?Category $categorie, ?ProductCondition $etat, CatalogueTri $tri, int $page, int $parPage): Paginator
    {
        // Catégorie et parent chargés avec le produit (addSelect) : voir la note de findActiveWithCategory().
        $qb = $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->leftJoin('c.parent', 'cp')
            ->addSelect('c', 'cp')
            ->where('p.active = true');

        if (null !== $categorie) {
            $qb->andWhere('c = :categorie OR cp = :categorie')
                // Type explicite : sans lui, l'UUID serait lié comme chaîne et ne matcherait pas BINARY(16).
                ->setParameter('categorie', $categorie->getId(), UuidType::NAME);
        }

        if (null !== $etat) {
            $qb->andWhere('p.itemCondition = :etat')->setParameter('etat', $etat);
        }

        match ($tri) {
            CatalogueTri::PrixCroissant => $qb->orderBy('p.priceInCents', 'ASC'),
            CatalogueTri::PrixDecroissant => $qb->orderBy('p.priceInCents', 'DESC'),
            CatalogueTri::Nouveautes => $qb->orderBy('p.id', 'DESC'),
        };
        // Départage stable pour que la pagination ne répète ni n'oublie aucun produit.
        if (CatalogueTri::Nouveautes !== $tri) {
            $qb->addOrderBy('p.id', 'DESC');
        }

        $qb->setFirstResult(($page - 1) * $parPage)->setMaxResults($parPage);

        return new Paginator($qb, fetchJoinCollection: false);
    }

    /**
     * Produits actifs d'une catégorie et de ses sous-catégories (profondeur limitée à 2 : sans récursion).
     * Les plus récents d'abord (UUIDv7 ordonné dans le temps).
     *
     * @return list<Product>
     */
    public function findActiveByCategory(Category $category): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->leftJoin('c.parent', 'cp')
            ->where('p.active = true')
            ->andWhere('c = :category OR cp = :category')
            // Type explicite : sans lui, l'ORM lie l'UUID comme chaîne de 36 caractères (ParameterType::STRING)
            // et la comparaison avec la colonne BINARY(16) ne matche jamais.
            ->setParameter('category', $category->getId(), UuidType::NAME)
            ->orderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
