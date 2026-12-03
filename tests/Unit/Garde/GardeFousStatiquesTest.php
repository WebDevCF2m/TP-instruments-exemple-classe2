<?php

declare(strict_types=1);

namespace App\Tests\Unit\Garde;

use PHPUnit\Framework\TestCase;

/**
 * Garde-fous statiques : le statut ne change que par le workflow, aucun float pour les montants.
 */
final class GardeFousStatiquesTest extends TestCase
{
    private const RACINE = __DIR__.'/../../..';

    /**
     * @return list<string>
     */
    private function fichiers(string $dossier, string $extension): array
    {
        $resultat = [];
        $iterateur = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::RACINE.'/'.$dossier, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterateur as $fichier) {
            if ($fichier->isFile() && $fichier->getExtension() === $extension) {
                $resultat[] = $fichier->getPathname();
            }
        }

        return $resultat;
    }

    public function testAucunAppelDirectASetStatusDansSrc(): void
    {
        $fautifs = [];
        foreach ($this->fichiers('src', 'php') as $chemin) {
            if ('Order.php' === basename($chemin) && str_contains($chemin, 'Entity')) {
                continue;
            }
            if (str_contains((string) file_get_contents($chemin), '->setStatus(')) {
                $fautifs[] = $chemin;
            }
        }

        self::assertSame([], $fautifs, 'Le statut doit changer via le workflow, jamais par ->setStatus().');
    }

    public function testAucunAppelDirectASetStatusDansTemplates(): void
    {
        $fautifs = [];
        foreach ($this->fichiers('templates', 'twig') as $chemin) {
            if (preg_match('/\.setStatus\(|->setStatus\(/', (string) file_get_contents($chemin))) {
                $fautifs[] = $chemin;
            }
        }

        self::assertSame([], $fautifs, 'Aucun template ne doit modifier le statut.');
    }

    public function testAucuneProprieteFloatPourLesMontantsEnCentimes(): void
    {
        $fautifs = [];
        foreach ($this->fichiers('src/Entity', 'php') as $chemin) {
            $code = (string) file_get_contents($chemin);
            if (preg_match_all('/(?:\?\s*float|float)\s+\$\w*InCents\w*/i', $code, $correspondances)) {
                $fautifs[$chemin] = $correspondances[0];
            }
        }

        self::assertSame([], $fautifs, 'Les montants (…InCents) doivent être des int, jamais des float.');
    }
}
