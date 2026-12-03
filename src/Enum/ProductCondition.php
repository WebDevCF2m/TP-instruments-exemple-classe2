<?php

declare(strict_types=1);

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * État d'un produit : neuf, occasion ou vintage (collection).
 */
enum ProductCondition: string implements TranslatableInterface
{
    case New = 'new';
    case Used = 'used';
    case Vintage = 'vintage';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('product_condition.'.$this->value, [], null, $locale);
    }
}
