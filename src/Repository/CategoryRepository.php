<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * Catégories racines triées par position, avec leurs enfants (évite le N+1 pour le menu).
     *
     * @return list<Category>
     */
    public function findRootsWithChildren(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.children', 'ch')
            ->addSelect('ch')
            ->where('r.parent IS NULL')
            ->orderBy('r.position', 'ASC')
            ->addOrderBy('ch.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Catégorie par slug, avec sa catégorie parente chargée dans la même requête (évite un objet « lazy »
     * qui entrerait en conflit avec le chargement du menu : voir ProductRepository::findActiveWithCategory()).
     */
    public function findOneBySlugWithParent(string $slug): ?Category
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.parent', 'cp')
            ->addSelect('cp')
            ->where('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
