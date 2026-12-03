<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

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
