<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\Embeddable\ShippingAddress;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Fabrique de commandes. Une commande naît toujours au statut « cart » (statut initial).
 * Les statuts suivants ne s'obtiennent que par le workflow « order_process » (jamais ici).
 *
 * Les lignes se passent via l'attribut « lignes » : liste de [Product, quantité].
 * Sans lignes, une ligne d'un produit créé à la volée est ajoutée.
 *
 * @extends PersistentObjectFactory<Order>
 */
final class OrderFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Order::class;
    }

    protected function defaults(): array|callable
    {
        $faker = self::faker();

        return [
            'user' => UserFactory::new(),
            'reference' => 'CS-'.date('Ymd').'-'.strtoupper($faker->unique()->bothify('??????')),
            'lignes' => [],
            'adresse' => null,
        ];
    }

    protected function initialize(): static
    {
        return $this->instantiateWith(static function (array $attributs): Order {
            /** @var User $utilisateur */
            $utilisateur = $attributs['user'];

            $adresse = $attributs['adresse'] ?? new ShippingAddress(
                fullName: $utilisateur->getFirstName().' '.$utilisateur->getLastName(),
                street: self::faker()->streetAddress(),
                postalCode: self::faker()->postcode(),
                city: self::faker()->city(),
                countryCode: 'FR',
            );

            $commande = new Order($utilisateur, $attributs['reference'], $adresse);

            /** @var list<array{0: Product, 1: int}> $lignes */
            $lignes = $attributs['lignes'] ?: [[ProductFactory::createOne(), 1]];
            foreach ($lignes as [$produit, $quantite]) {
                $commande->addItem(new OrderItem($commande, $produit, $quantite));
            }

            return $commande;
        });
    }
}
