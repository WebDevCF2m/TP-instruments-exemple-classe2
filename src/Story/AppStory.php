<?php

declare(strict_types=1);

namespace App\Story;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use App\Enum\ProductCondition;
use App\Factory\CategoryFactory;
use App\Factory\OrderFactory;
use App\Factory\ProductFactory;
use App\Factory\UserFactory;
use Symfony\Component\Filesystem\Filesystem;
use Zenstruck\Foundry\Attribute\AsFixture;
use Zenstruck\Foundry\Story;

/**
 * Données de démo de la boutique de clarinettes et saxophones.
 *
 * Chargée par « doctrine:fixtures:load -n » (fixture « main ») et réutilisable dans les tests.
 * Montants en centimes (int). Les commandes restent au statut « cart » : les statuts payé,
 * expédié, etc. s'obtiennent uniquement par les transitions du workflow « order_process ».
 */
#[AsFixture(name: 'main')]
final class AppStory extends Story
{
    /** Comptes de démo (mot de passe de DEV : voir UserFactory::MOT_DE_PASSE_DEV). */
    public const EMAIL_ADMIN = 'admin@example.com';
    public const EMAIL_CLIENT = 'client@example.com';

    /** Sources versionnées des images de démo (générées par fixtures/generer-images.php). */
    private const DOSSIER_IMAGES_SOURCE = __DIR__.'/../../fixtures/images';
    private const DOSSIER_UPLOADS = __DIR__.'/../../public/uploads/products';

    public function build(): void
    {
        $sousCategories = $this->creerCategories();
        $produits = $this->creerProduits($sousCategories);
        $this->creerUtilisateursEtCommandes($produits);
    }

    /**
     * @return array<string, Category> sous-catégories indexées par leur slug
     */
    private function creerCategories(): array
    {
        $arbre = [
            ['Clarinettes', 'Clarinettes de toutes tessitures, de l\'étude à la scène.', ['Sib', 'La', 'Basses']],
            ['Saxophones', 'Saxophones neufs, d\'occasion et pièces de collection.', ['Soprano', 'Alto', 'Ténor', 'Baryton']],
            ['Accessoires', 'Matériel associé : becs, anches, ligatures, étuis et entretien.', ['Becs', 'Anches', 'Ligatures', 'Étuis', 'Entretien']],
        ];

        $sousCategories = [];
        foreach ($arbre as $positionRacine => [$nomRacine, $description, $enfants]) {
            $racine = CategoryFactory::racine($nomRacine, $positionRacine + 1, $description);
            foreach ($enfants as $positionEnfant => $nomEnfant) {
                $enfant = CategoryFactory::sousCategorie($racine, $nomEnfant, $positionEnfant + 1);
                $sousCategories[$enfant->getSlug()] = $enfant;
            }
        }

        return $sousCategories;
    }

    /**
     * @param array<string, Category> $sousCategories
     *
     * @return list<Product>
     */
    private function creerProduits(array $sousCategories): array
    {
        $systemeDeFichiers = new Filesystem();
        $systemeDeFichiers->mkdir(self::DOSSIER_UPLOADS);

        $produits = [];
        foreach (self::catalogue() as $slugCategorie => $lignes) {
            foreach ($lignes as $ligne) {
                [$marque, $modele, $etat, $annee, $prixEnCentimes, $stock, $description] = $ligne;
                $options = $ligne[7] ?? [];

                $nom = $marque.' '.$modele;
                $attributs = [
                    'category' => $sousCategories[$slugCategorie],
                    'brand' => $marque,
                    'name' => $nom,
                    'description' => $description,
                    'itemCondition' => $etat,
                    'manufactureYear' => $annee,
                    'priceInCents' => $prixEnCentimes,
                    'stock' => $stock,
                    'active' => !\in_array('inactif', $options, true),
                ];

                // Quelques produits n'ont volontairement pas d'image (cas à tester côté vitrine).
                if (!\in_array('sans-image', $options, true)) {
                    $attributs['imageFilename'] = $this->copierImage($systemeDeFichiers, $slugCategorie, $nom);
                }

                $produits[] = ProductFactory::createOne($attributs);
            }
        }

        return $produits;
    }

    /**
     * Copie l'image source de la sous-catégorie vers public/uploads/products/ sous un nom
     * propre au produit (déterministe : un rechargement écrase au lieu d'accumuler).
     */
    private function copierImage(Filesystem $systemeDeFichiers, string $slugCategorie, string $nomProduit): string
    {
        $nomFichier = 'demo-'.substr(md5($nomProduit), 0, 12).'-'.$slugCategorie.'.jpg';
        $systemeDeFichiers->copy(self::DOSSIER_IMAGES_SOURCE.'/'.$slugCategorie.'.jpg', self::DOSSIER_UPLOADS.'/'.$nomFichier, true);

        return $nomFichier;
    }

    /**
     * @param list<Product> $produits
     */
    private function creerUtilisateursEtCommandes(array $produits): void
    {
        $admin = UserFactory::new()->admin()->create([
            'email' => self::EMAIL_ADMIN,
            'firstName' => 'Camille',
            'lastName' => 'Administrateur',
        ]);
        $client = UserFactory::createOne([
            'email' => self::EMAIL_CLIENT,
            'firstName' => 'Claire',
            'lastName' => 'Dupont',
        ]);
        $autresClients = UserFactory::createMany(4);

        /** @var list<User> $clients */
        $clients = [$client, ...$autresClients];

        // Paniers : produits actifs et en stock uniquement.
        $disponibles = array_values(array_filter($produits, static fn (Product $p): bool => $p->isActive() && $p->getStock() > 0));

        // Panier du client de démo : un instrument et deux boîtes d'anches (snapshot à tester).
        $instrument = $this->premierDisponible($disponibles, 'Yamaha YAS-280');
        $anches = $this->premierDisponible($disponibles, 'Vandoren Traditionnelles');
        OrderFactory::createOne([
            'user' => $client,
            'lignes' => [[$instrument, 1], [$anches, 2]],
        ]);

        // Paniers des autres clients : 1 à 3 lignes tirées dans le catalogue disponible.
        foreach ($autresClients as $indice => $utilisateur) {
            $lignes = [];
            foreach (\array_slice($disponibles, ($indice * 7) % \count($disponibles), 1 + $indice % 3) as $produit) {
                $lignes[] = [$produit, 1 + $indice % 2];
            }

            OrderFactory::createOne(['user' => $utilisateur, 'lignes' => $lignes]);
        }

        // Un panier pour l'administrateur (utile pour tester le panier connecté).
        OrderFactory::createOne(['user' => $admin, 'lignes' => [[$disponibles[0], 1]]]);

        $this->addState('admin', $admin);
        $this->addState('client', $client);
    }

    /**
     * @param list<Product> $produits
     */
    private function premierDisponible(array $produits, string $debutDeNom): Product
    {
        foreach ($produits as $produit) {
            if (str_starts_with($produit->getName(), $debutDeNom)) {
                return $produit;
            }
        }

        throw new \LogicException(sprintf('Produit de démo introuvable : « %s ».', $debutDeNom));
    }

    /**
     * Catalogue de démo par sous-catégorie : [marque, modèle, état, année, prix en centimes, stock,
     * description, options facultatives ('inactif', 'sans-image')].
     *
     * @return array<string, list<array<int, mixed>>>
     */
    private static function catalogue(): array
    {
        $neuf = ProductCondition::New;
        $occasion = ProductCondition::Used;
        $vintage = ProductCondition::Vintage;

        return [
            'clarinettes-sib' => [
                ['Buffet Crampon', 'E13 Sib', $neuf, null, 169000, 4, 'Clarinette en grenadille, référence des conservatoires, mécanique argentée.'],
                ['Buffet Crampon', 'R13 Sib', $neuf, null, 349000, 2, 'Le modèle de concert légendaire, timbre chaud et projection remarquable.'],
                ['Yamaha', 'YCL-255 Sib', $neuf, null, 69900, 8, 'Clarinette d\'étude en ABS, robuste et accessible pour débuter.'],
                ['Selmer Paris', 'Privilège Sib', $occasion, 2012, 289000, 1, 'Instrument de professionnel d\'occasion, révisé en atelier, très bon état.'],
                ['Leblanc', 'Concerto Sib', $vintage, 1968, 95000, 1, 'Clarinette française des années 1960, sonorité ronde, exemplaire unique.', ['sans-image']],
            ],
            'clarinettes-la' => [
                ['Buffet Crampon', 'Tosca La', $neuf, null, 450000, 2, 'Clarinette en La de haut de gamme, intonation précise et son sombre.'],
                ['Selmer Paris', 'Série 9 La', $occasion, 2005, 160000, 1, 'Clarinette en La d\'occasion, tampons refaits, livrée avec son étui.'],
                ['Yamaha', 'YCL-650 La', $neuf, null, 310000, 1, 'Clarinette en La professionnelle, actuellement indisponible à la vente.', ['inactif']],
            ],
            'clarinettes-basses' => [
                ['Buffet Crampon', 'Prestige Basse Sib', $neuf, null, 750000, 1, 'Clarinette basse descendant à l\'ut grave, pavillon et bocal en métal.'],
                ['Selmer Paris', 'Modèle 67 Basse', $occasion, 2003, 480000, 1, 'Clarinette basse d\'occasion, révision complète, très bonne intonation.'],
                ['Leblanc', '7168 Basse Sib', $vintage, 1975, 390000, 1, 'Clarinette basse vintage des années 1970, patine d\'époque, pièce de collection.'],
            ],
            'saxophones-soprano' => [
                ['Yanagisawa', 'SC-WO10 Elite', $neuf, null, 289000, 2, 'Soprano droit en laiton verni, équilibre et justesse exemplaires.'],
                ['Yamaha', 'YSS-475 II', $neuf, null, 119000, 3, 'Soprano droit idéal pour le passage de l\'alto au soprano.'],
                ['Selmer Paris', 'Série III Soprano', $occasion, 2010, 220000, 1, 'Soprano d\'occasion de grande marque, vernis d\'origine, bon état général.'],
            ],
            'saxophones-alto' => [
                ['Yamaha', 'YAS-280', $neuf, null, 149000, 6, 'Saxophone alto d\'étude, léger et facile à jouer, étui fourni.'],
                ['Yanagisawa', 'A-WO1', $neuf, null, 259000, 2, 'Alto en laiton verni, mécanique réactive et son rond.'],
                ['Keilwerth', 'SX90R Alto', $neuf, null, 420000, 1, 'Alto de concert au timbre profond, finition gravée à la main.'],
                ['Selmer Paris', 'Série III Alto', $occasion, 2008, 290000, 1, 'Alto d\'occasion de référence, révisé par notre atelier.'],
                ['Selmer Paris', 'Mark VI Alto', $vintage, 1967, 780000, 1, 'Le mythique Mark VI, numéro de série d\'époque, pièce rare de collection.'],
                ['Conn', '6M « Naked Lady » Alto', $vintage, 1930, 340000, 1, 'Alto américain des années 1930 à la gravure Art déco, pièce de musée jouable.'],
            ],
            'saxophones-tenor' => [
                ['Yamaha', 'YTS-480', $neuf, null, 215000, 3, 'Saxophone ténor intermédiaire, sonorité pleine et mécanique fiable.'],
                ['Yanagisawa', 'T-WO10', $neuf, null, 399000, 2, 'Ténor professionnel en laiton, grande projection, réglage soigné.'],
                ['Selmer Paris', 'Mark VI Ténor', $vintage, 1966, 1250000, 1, 'Ténor Mark VI de 1966, vernis d\'origine, instrument recherché des collectionneurs.'],
                ['King', 'Super 20 Ténor', $vintage, 1955, 480000, 1, 'Ténor américain des années 1950, son large et caractère unique.'],
                ['Conn', '10M Ténor', $vintage, 1940, 560000, 0, 'Ténor Conn des années 1940, vendu : fiche conservée pour mémoire.', ['inactif']],
            ],
            'saxophones-baryton' => [
                ['Yamaha', 'YBS-480', $neuf, null, 459000, 1, 'Baryton descendant au la grave, robuste et confortable.'],
                ['Selmer Paris', 'Série II Baryton', $occasion, 1990, 520000, 1, 'Baryton d\'occasion, tampons neufs, son riche dans le grave.'],
                ['Conn', '12M Baryton', $vintage, 1938, 690000, 1, 'Baryton Conn de 1938, pièce de collection rare en état de jeu.'],
            ],
            'accessoires-becs' => [
                ['Vandoren', 'B45 Clarinette Sib', $neuf, null, 12900, 10, 'Bec de clarinette Sib, ouverture moyenne, son polyvalent.'],
                ['Vandoren', 'Jumbo Java T75 Ténor', $neuf, null, 12500, 8, 'Bec de saxophone ténor en ébonite, son chaud et facile.'],
                ['Vandoren', 'V16 A6 Alto', $neuf, null, 13500, 7, 'Bec de saxophone alto en ébonite, projection et brillance.'],
                ['Selmer Paris', 'S80 C* Alto', $neuf, null, 8900, 9, 'Bec classique pour saxophone alto, timbre rond et précis.'],
                ['Otto Link', 'Florida Ténor', $vintage, 1955, 59000, 1, 'Bec de ténor Florida des années 1950, métal d\'origine, pièce de collection.', ['sans-image']],
                ['Meyer', '5M Alto', $neuf, null, 24000, 5, 'Bec de saxophone alto en ébonite, son jazz classique.'],
            ],
            'accessoires-anches' => [
                ['Vandoren', 'Traditionnelles Sib n°3 (boîte de 10)', $neuf, null, 3590, 40, 'Anches de clarinette Sib, la référence des clarinettistes.'],
                ['Rico', 'Royal Alto n°2,5 (boîte de 10)', $neuf, null, 3190, 35, 'Anches de saxophone alto régulières et abordables.'],
                ["D'Addario", 'Reserve Ténor n°3 (boîte de 10)', $neuf, null, 5990, 20, 'Anches sélectionnées de saxophone ténor, grande constance.'],
                ['Vandoren', 'Java Ténor n°3 (boîte de 5)', $neuf, null, 3290, 30, 'Anches de saxophone ténor au son jazz chaleureux.'],
                ['Vandoren', 'V12 Sib n°3,5 (boîte de 10)', $neuf, null, 4290, 0, 'Anches de clarinette Sib épaisses, retirées de la vente.', ['inactif', 'sans-image']],
            ],
            'accessoires-ligatures' => [
                ['Rico', 'H-Ligature Clarinette', $neuf, null, 2990, 15, 'Ligature en métal pour clarinette, maintien uniforme de l\'anche.'],
                ['Vandoren', 'Optimum Alto', $neuf, null, 6490, 12, 'Ligature à plaquettes interchangeables pour saxophone alto.'],
                ['Francois Louis', 'Ultimate Ténor', $neuf, null, 18900, 4, 'Ligature de luxe pour bec de saxophone ténor, résonance libérée.'],
            ],
            'accessoires-etuis' => [
                ['Gewa', 'Étui Alto Premium', $neuf, null, 24900, 6, 'Étui rigide et léger pour saxophone alto, intérieur feutré.'],
                ['Marcus Bonna', 'Étui Clarinette Sib', $neuf, null, 22900, 5, 'Étui en fibre pour clarinette Sib, compartiment pour accessoires.'],
                ['Protec', 'Housse Ténor', $neuf, null, 15900, 8, 'Housse de saxophone ténor rembourrée avec bretelles dorsales.'],
            ],
            'accessoires-entretien' => [
                ['Buffet Crampon', 'Écouvillon Clarinette Sib', $neuf, null, 1490, 25, 'Écouvillon en microfibre pour nettoyer l\'intérieur de la clarinette.'],
                ['Selmer Paris', 'Graisse à liège', $neuf, null, 590, 50, 'Graisse pour les lièges de clarinette et de saxophone.'],
                ['Music Medic', 'Kit d\'entretien Saxophone', $neuf, null, 3490, 12, 'Kit complet : écouvillon, chamoisine, graisse et tournevis.'],
                ['Yamaha', 'Huile de mécanique', $neuf, null, 690, 30, 'Huile fine pour la mécanique des instruments à vent en bois et en cuivre.', ['sans-image']],
            ],
        ];
    }
}
