<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Product;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;

final class ProductTest extends TestCase
{
    public function testSetImageFileMetAJourUpdatedAt(): void
    {
        $produit = new Product();
        $avant = $produit->getUpdatedAt();
        usleep(2000);

        $produit->setImageFile(new File(__FILE__, false));

        self::assertGreaterThan($avant, $produit->getUpdatedAt(), 'updatedAt doit avancer quand un fichier est fourni.');
    }

    public function testSetImageFileNullNeTouchePasUpdatedAt(): void
    {
        $produit = new Product();
        $avant = $produit->getUpdatedAt();

        $produit->setImageFile(null);

        self::assertSame($avant, $produit->getUpdatedAt(), 'updatedAt ne doit pas changer sans fichier.');
    }
}
