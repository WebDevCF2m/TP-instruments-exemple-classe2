<?php

declare(strict_types=1);

namespace App\Entity\Embeddable;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Adresse de livraison figée dans la commande (colonnes préfixées « shipping_»).
 */
#[ORM\Embeddable]
final readonly class ShippingAddress
{
    public function __construct(
        #[ORM\Column(length: 150)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 150)]
        public string $fullName,

        #[ORM\Column(length: 255)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $street,

        #[ORM\Column(length: 20)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 20)]
        public string $postalCode,

        #[ORM\Column(length: 100)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $city,

        #[ORM\Column(type: Types::STRING, length: 2, options: ['fixed' => true])]
        #[Assert\Country]
        public string $countryCode,
    ) {
    }
}
