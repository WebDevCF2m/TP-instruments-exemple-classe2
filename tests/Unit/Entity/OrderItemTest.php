<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Category;
use App\Entity\Embeddable\ShippingAddress;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use App\Enum\OrderStatus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\UuidV7;

final class OrderItemTest extends TestCase
{
    private function creerProduit(): Product
    {
        return (new Product())
            ->setName('Saxophone alto Selmer')
            ->setPriceInCents(129900)
            ->setImageFilename('selmer.jpg');
    }

    private function creerCommande(): Order
    {
        return new Order(new User(), 'CS-20261203-ABC123', new ShippingAddress('Jean Dupont', '1 rue de la Paix', '75002', 'Paris', 'FR'));
    }

    public function testLaLigneCopieNomImageEtPrixDuProduit(): void
    {
        $ligne = new OrderItem($this->creerCommande(), $this->creerProduit(), 2);

        self::assertSame('Saxophone alto Selmer', $ligne->getProductName(), 'Le nom doit être copié.');
        self::assertSame('selmer.jpg', $ligne->getProductImage(), 'L\'image doit être copiée.');
        self::assertSame(129900, $ligne->getUnitPriceInCents(), 'Le prix unitaire doit être copié en centimes.');
        self::assertSame(259800, $ligne->getLineTotalInCents(), 'Le total de ligne est prix x quantité, en centimes.');
    }

    public function testLeSnapshotResteFigeQuandLeProduitChange(): void
    {
        $produit = $this->creerProduit();
        $ligne = new OrderItem($this->creerCommande(), $produit, 1);

        $produit->setName('Autre nom')->setPriceInCents(1)->setImageFilename(null);

        self::assertSame('Saxophone alto Selmer', $ligne->getProductName(), 'Le nom du snapshot ne doit pas changer.');
        self::assertSame('selmer.jpg', $ligne->getProductImage(), 'L\'image du snapshot ne doit pas changer.');
        self::assertSame(129900, $ligne->getUnitPriceInCents(), 'Le prix du snapshot ne doit pas changer.');
    }

    public function testUneQuantiteInferieureAUnEstRefusee(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new OrderItem($this->creerCommande(), $this->creerProduit(), 0);
    }

    public function testAddItemRecalculeLeTotalEnCentimes(): void
    {
        $commande = $this->creerCommande();
        $commande->addItem(new OrderItem($commande, $this->creerProduit(), 2));
        $commande->addItem(new OrderItem($commande, $this->creerProduit()->setPriceInCents(1999), 3));

        self::assertSame(259800 + 5997, $commande->getTotalInCents(), 'Le total doit être la somme exacte des lignes.');
        self::assertCount(2, $commande->getItems());
    }

    public function testAddItemEstRefuseHorsStatutPanier(): void
    {
        $commande = $this->creerCommande();
        $commande->setStatus(OrderStatus::PendingPayment);

        $this->expectException(\LogicException::class);

        $commande->addItem(new OrderItem($commande, $this->creerProduit(), 1));
    }

    public function testLesIdentifiantsSontDesUuidV7(): void
    {
        $commande = $this->creerCommande();

        self::assertInstanceOf(UuidV7::class, $commande->getId(), 'Order doit avoir un UUIDv7.');
        self::assertInstanceOf(UuidV7::class, (new OrderItem($commande, $this->creerProduit(), 1))->getId(), 'OrderItem doit avoir un UUIDv7.');
        self::assertInstanceOf(UuidV7::class, (new Product())->getId(), 'Product doit avoir un UUIDv7.');
        self::assertInstanceOf(UuidV7::class, (new User())->getId(), 'User doit avoir un UUIDv7.');
        self::assertInstanceOf(UuidV7::class, (new Category())->getId(), 'Category doit avoir un UUIDv7.');
    }
}
