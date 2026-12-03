<?php

declare(strict_types=1);

/**
 * Génère les visuels de substitution de la démo (aucune image du web : droits d'auteur).
 * Un JPEG 800x800 par sous-catégorie : fond coloré par famille + nom de la sous-catégorie.
 *
 * Usage (depuis le conteneur php) : php fixtures/generer-images.php
 * Les images produites dans fixtures/images/ sont versionnées ; la story AppStory les copie
 * dans public/uploads/products/ au chargement des fixtures.
 */

// [slug de la sous-catégorie => [famille, libellé, [R, G, B]]]
$visuels = [
    'clarinettes-sib' => ['Clarinettes', 'Sib', [40, 70, 110]],
    'clarinettes-la' => ['Clarinettes', 'La', [55, 95, 140]],
    'clarinettes-basses' => ['Clarinettes', 'Basses', [25, 50, 85]],
    'saxophones-soprano' => ['Saxophones', 'Soprano', [150, 105, 25]],
    'saxophones-alto' => ['Saxophones', 'Alto', [175, 125, 35]],
    'saxophones-tenor' => ['Saxophones', 'Tenor', [135, 90, 20]],
    'saxophones-baryton' => ['Saxophones', 'Baryton', [110, 70, 15]],
    'accessoires-becs' => ['Accessoires', 'Becs', [110, 50, 70]],
    'accessoires-anches' => ['Accessoires', 'Anches', [135, 65, 85]],
    'accessoires-ligatures' => ['Accessoires', 'Ligatures', [95, 40, 60]],
    'accessoires-etuis' => ['Accessoires', 'Etuis', [80, 35, 50]],
    'accessoires-entretien' => ['Accessoires', 'Entretien', [120, 55, 75]],
];

$dossier = __DIR__.'/images';
if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
    throw new RuntimeException('Impossible de créer '.$dossier);
}

/**
 * Écrit un texte centré, agrandi (la police intégrée de GD est minuscule).
 */
function ecrireCentre(GdImage $image, string $texte, int $yCentre, int $echelle, int $couleur, int $fond): void
{
    $police = 5;
    $largeur = imagefontwidth($police) * strlen($texte);
    $hauteur = imagefontheight($police);

    $petite = imagecreatetruecolor($largeur, $hauteur);
    imagefill($petite, 0, 0, $fond);
    imagestring($petite, $police, 0, 0, $texte, $couleur);

    $largeurFinale = $largeur * $echelle;
    $hauteurFinale = $hauteur * $echelle;
    imagecopyresized($image, $petite, (int) ((800 - $largeurFinale) / 2), $yCentre - (int) ($hauteurFinale / 2), 0, 0, $largeurFinale, $hauteurFinale, $largeur, $hauteur);
}

foreach ($visuels as $slug => [$famille, $libelle, [$r, $g, $b]]) {
    $image = imagecreatetruecolor(800, 800);
    $fond = imagecolorallocate($image, $r, $g, $b);
    $clair = imagecolorallocate($image, 245, 235, 215);
    $liseret = imagecolorallocate($image, min(255, $r + 50), min(255, $g + 50), min(255, $b + 50));
    imagefill($image, 0, 0, $fond);
    imagerectangle($image, 30, 30, 769, 769, $liseret);
    imagerectangle($image, 34, 34, 765, 765, $liseret);

    ecrireCentre($image, strtoupper($famille), 300, 4, $liseret, $fond);
    ecrireCentre($image, strtoupper($libelle), 420, (int) max(4, min(9, 600 / (strlen($libelle) * 9))), $clair, $fond);
    ecrireCentre($image, 'IMAGE DE DEMONSTRATION', 700, 2, $liseret, $fond);

    $chemin = $dossier.'/'.$slug.'.jpg';
    imagejpeg($image, $chemin, 70);
    printf("%s (%d Ko)\n", $chemin, (int) round(filesize($chemin) / 1024));
}
