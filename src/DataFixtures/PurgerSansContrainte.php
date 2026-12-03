<?php

declare(strict_types=1);

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Purger\PurgerFactory;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\Common\DataFixtures\Purger\ORMPurgerInterface;
use Doctrine\Common\DataFixtures\Purger\PurgerInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Purge de « doctrine:fixtures:load » compatible avec la hiérarchie de catégories.
 *
 * La clé étrangère auto-référencée « category.parent_id » (ON DELETE RESTRICT, ADR 0001) fait
 * échouer la purge par DELETE de l'ORMPurger (ordre de suppression indéterminé entre parent et
 * enfants) ; TRUNCATE échoue aussi (DDL dans une transaction). On désactive donc temporairement
 * la vérification des clés étrangères pendant la purge, uniquement pour le chargement des fixtures
 * (jamais en production : le bundle de fixtures n'existe qu'en dev et en test).
 *
 * @implements PurgerFactory<PurgerInterface>
 */
final class PurgerSansContrainte implements PurgerFactory, ORMPurgerInterface
{
    private EntityManagerInterface $em;

    /** @var list<string> */
    private array $exclusions = [];

    public function createForEntityManager(
        ?string $emName,
        EntityManagerInterface $em,
        array $excluded = [],
        bool $purgeWithTruncate = false,
    ): PurgerInterface {
        $purgeur = new self();
        $purgeur->em = $em;
        $purgeur->exclusions = $excluded;

        return $purgeur;
    }

    public function setEntityManager(EntityManagerInterface $em): void
    {
        $this->em = $em;
    }

    public function purge(): void
    {
        $connexion = $this->em->getConnection();
        $connexion->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            (new ORMPurger($this->em, $this->exclusions))->purge();
        } finally {
            $connexion->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
