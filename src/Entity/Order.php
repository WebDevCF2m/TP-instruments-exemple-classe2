<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Embeddable\ShippingAddress;
use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Commande client. Table « customer_order » car ORDER est un mot réservé SQL.
 * Le statut ne change que par le workflow « order_process ».
 */
#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'customer_order')]
#[ORM\UniqueConstraint(name: 'uniq_order_reference', columns: ['reference'])]
#[ORM\UniqueConstraint(name: 'uniq_order_payment_reference', columns: ['payment_reference'])]
#[ORM\Index(name: 'idx_order_user_created', columns: ['user_id', 'created_at'])]
#[ORM\Index(name: 'idx_order_status', columns: ['status'])]
#[ORM\HasLifecycleCallbacks]
class Order
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private readonly Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'orders')]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'RESTRICT')]
    private User $user;

    /** Référence lisible « CS-AAAAMMJJ-XXXXXX ». */
    #[ORM\Column(length: 20)]
    private string $reference;

    #[ORM\Column(length: 20, enumType: OrderStatus::class, options: ['default' => 'cart'])]
    private OrderStatus $status = OrderStatus::Cart;

    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true])]
    private int $totalInCents = 0;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $paymentReference = null;

    #[ORM\Embedded(class: ShippingAddress::class, columnPrefix: 'shipping_')]
    #[Assert\Valid]
    private ShippingAddress $shippingAddress;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'])]
    #[Assert\Count(min: 1, minMessage: 'Une commande doit contenir au moins une ligne.')]
    private Collection $items;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    public function __construct(User $user, string $reference, ShippingAddress $shippingAddress)
    {
        $this->id = Uuid::v7();
        $this->user = $user;
        $this->reference = $reference;
        $this->shippingAddress = $shippingAddress;
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    /**
     * Réservé au marking store du workflow « order_process » (type « method »).
     * Ne jamais l'appeler directement : passer par le workflow (apply / can).
     *
     * @internal
     *
     * @param array<string, mixed> $context
     */
    public function setStatus(OrderStatus $status, array $context = []): void
    {
        $this->status = $status;
    }

    public function getTotalInCents(): int
    {
        return $this->totalInCents;
    }

    public function getPaymentReference(): ?string
    {
        return $this->paymentReference;
    }

    public function setPaymentReference(?string $paymentReference): static
    {
        $this->paymentReference = $paymentReference;

        return $this;
    }

    public function getShippingAddress(): ShippingAddress
    {
        return $this->shippingAddress;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    /**
     * Ajoute une ligne et recalcule le total. Refusé hors statut « cart » :
     * ensuite, lignes et total sont figés.
     */
    public function addItem(OrderItem $item): static
    {
        if (OrderStatus::Cart !== $this->status) {
            throw new \LogicException('Les lignes d\'une commande ne peuvent plus être modifiées une fois le panier validé.');
        }

        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $this->recalculateTotal();
        }

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function setPaidAt(?\DateTimeImmutable $paidAt): static
    {
        $this->paidAt = $paidAt;

        return $this;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    private function recalculateTotal(): void
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item->getLineTotalInCents();
        }

        $this->totalInCents = $total;
    }
}
