<?php

declare(strict_types=1);

namespace App\Tests\Unit\Twig;

use App\Service\PrixFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PrixFormatterTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function montants(): iterable
    {
        $nb = "\u{00A0}";

        yield 'zéro' => [0, '0,00'.$nb.'€'];
        yield 'quelques centimes' => [5, '0,05'.$nb.'€'];
        yield 'centimes entiers' => [1999, '19,99'.$nb.'€'];
        yield 'euros ronds' => [12900, '129,00'.$nb.'€'];
        yield 'milliers' => [125000, '1'.$nb.'250,00'.$nb.'€'];
        yield 'dizaines de milliers' => [1250099, '12'.$nb.'500,99'.$nb.'€'];
        yield 'négatif' => [-250, '-2,50'.$nb.'€'];
    }

    #[DataProvider('montants')]
    public function testFormatageDesCentimesEnEuros(int $centimes, string $attendu): void
    {
        self::assertSame($attendu, (new PrixFormatter())->formater($centimes));
    }
}
