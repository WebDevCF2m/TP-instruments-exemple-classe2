<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Formate un montant en centimes (int) en euros à la française : 125000 -> « 1 250,00 € ».
 * Calcul entier uniquement (aucun float). Espaces insécables (U+00A0) pour éviter les retours à la ligne.
 */
final class PrixFormatter
{
    private const ESPACE_INSECABLE = "\u{00A0}";

    public function formater(int $centimes): string
    {
        $signe = $centimes < 0 ? '-' : '';
        $absolu = abs($centimes);
        $euros = intdiv($absolu, 100);
        $reste = $absolu % 100;

        return \sprintf(
            '%s%s,%02d%s€',
            $signe,
            number_format($euros, 0, '', self::ESPACE_INSECABLE),
            $reste,
            self::ESPACE_INSECABLE,
        );
    }
}
