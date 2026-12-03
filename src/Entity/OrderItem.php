<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrderItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Ligne de commande : archive immuable (snapshot du produit à l'achat), sans aucun setter.
 * Seul le lien « product » peut être mis à NULL par la base (ON DELETE SET NULL).
 */
#[ORM\Entity(repositoryClass: OrderItemRepository::class, readOnly: true)]
#[ORM\Table(name: 'order_item')]
class OrderItem
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private readonly Uuid $id;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'order_id', nullable: false, onDelete: 'CASCADE')]
    private readonly Order $order;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(name: 'product_id', nullable: true, onDelete: 'SET NULL')]
    private readonly ?Product $product;

    /** Snapshot de Product::name. */
    #[ORM\Column(length: 150)]
    private readonly string $productName;

    /** Snapshot de Product::imageFilename. */
    #[ORM\Column(length: 255, nullable: true)]
    private readonly ?string $productImage;

    /** Snapshot de Product::priceInCents. */
    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true])]
    private readonly int $unitPriceInCents;

    #[ORM\Column(type: Types::SMALLINT, options: ['unsigned' => true])]
    private readonly int $quantity;

    public function __construct(Order $order, Product $product, int $quantity)
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('La quantité doit être supérieure ou égale à 1.');
        }

        $this->id = Uuid::v7();
        $this->order = $order;
        $this->product = $product;
        $this->productName = $product->getName();
        $this->productImage = $product->getImageFilename();
        $this->unitPriceInCents = $product->getPriceInCents();
        $this->quantity = $quantity;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getProductImage(): ?string
    {
        return $this->productImage;
    }

    public function getUnitPriceInCents(): int
    {
        return $this->unitPriceInCents;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getLineTotalInCents(): int
    {
        return $this->unitPriceInCents * $this->quantity;
    }
}
