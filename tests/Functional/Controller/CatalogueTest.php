<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Enum\ProductCondition;
use App\Factory\CategoryFactory;
use App\Factory\ProductFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Pages publiques du catalogue (accueil, listes, détail) contre la base de test.
 */
final class CatalogueTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const NB = "\u{00A0}";

    /**
     * Client sans redémarrage du noyau entre deux requêtes : Foundry conserve les entités créées
     * dans le gestionnaire d'entités du test, un redémarrage les rendrait incohérentes.
     */
    private function client(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();

        return $client;
    }

    /**
     * Requête GET après avoir vidé le gestionnaire d'entités : comme en production, les entités sont rechargées
     * depuis la base (objets « lazy » compris) au lieu d'être déjà présentes depuis la création par Foundry.
     */
    private function requete(KernelBrowser $client, string $url): Crawler
    {
        self::getContainer()->get('doctrine')->getManager()->clear();

        return $client->request('GET', $url);
    }

    /**
     * @return list<\App\Entity\Category>
     */
    private function creerArbre(): array
    {
        $racine = CategoryFactory::createOne(['name' => 'Saxophones', 'slug' => 'saxophones', 'position' => 1]);
        $alto = CategoryFactory::createOne(['name' => 'Alto', 'slug' => 'saxophones-alto', 'parent' => $racine, 'position' => 1]);
        $tenor = CategoryFactory::createOne(['name' => 'Ténor', 'slug' => 'saxophones-tenor', 'parent' => $racine, 'position' => 2]);
        $autre = CategoryFactory::createOne(['name' => 'Clarinettes', 'slug' => 'clarinettes', 'position' => 2]);

        return [$racine, $alto, $tenor, $autre];
    }

    public function testAccueilRepond200EtAfficheLeMenu(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        ProductFactory::createOne(['category' => $alto, 'name' => 'Yamaha Alto Test']);

        $this->requete($client, '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.menu', 'Saxophones');
        self::assertSelectorTextContains('main', 'Yamaha Alto Test');
    }

    public function testListeAfficheLesActifsEtMasqueLesInactifs(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        ProductFactory::createOne(['category' => $alto, 'name' => 'Produit Visible']);
        ProductFactory::createOne(['category' => $alto, 'name' => 'Produit Retire', 'active' => false]);

        $this->requete($client, '/catalogue');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Produit Visible');
        self::assertSelectorTextNotContains('main', 'Produit Retire');
    }

    public function testCategorieFamilleMontreLesProduitsDesSousCategories(): void
    {
        $client = $this->client();
        [, $alto, $tenor, $autre] = $this->creerArbre();
        ProductFactory::createOne(['category' => $alto, 'name' => 'Alto Un']);
        ProductFactory::createOne(['category' => $tenor, 'name' => 'Tenor Un']);
        ProductFactory::createOne(['category' => $autre, 'name' => 'Clarinette Un']);

        $this->requete($client, '/catalogue/saxophones');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Alto Un');
        self::assertSelectorTextContains('main', 'Tenor Un');
        self::assertSelectorTextNotContains('main', 'Clarinette Un');

        $this->requete($client, '/catalogue/saxophones-alto');
        self::assertSelectorTextContains('main', 'Alto Un');
        self::assertSelectorTextNotContains('main', 'Tenor Un');
    }

    public function testSlugDeCategorieInconnuRepond404(): void
    {
        $client = $this->client();

        $this->requete($client, '/catalogue/n-existe-pas');

        self::assertResponseStatusCodeSame(404);
    }

    public function testFiltreParEtatEtTriParPrix(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        ProductFactory::createOne(['category' => $alto, 'name' => 'Cher Neuf', 'priceInCents' => 300000]);
        ProductFactory::createOne(['category' => $alto, 'name' => 'Pas Cher Neuf', 'priceInCents' => 10000]);
        ProductFactory::createOne(['category' => $alto, 'name' => 'Ancien', 'priceInCents' => 50000, 'itemCondition' => ProductCondition::Vintage]);

        $crawler = $this->requete($client, '/catalogue?etat=vintage');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Ancien');
        self::assertSelectorTextNotContains('main', 'Cher Neuf');

        $crawler = $this->requete($client, '/catalogue?tri=prix_asc');
        $titres = $crawler->filter('.carte__titre')->each(static fn ($n): string => trim($n->text()));
        self::assertSame(['Pas Cher Neuf', 'Ancien', 'Cher Neuf'], $titres);

        // Le formulaire envoie un « etat » vide quand « Tous » est choisi.
        $this->requete($client, '/catalogue?etat=&tri=prix_desc');
        self::assertResponseIsSuccessful();
    }

    public function testParametresInvalidesRepondent404(): void
    {
        $client = $this->client();

        $this->requete($client, '/catalogue?tri=nimporte');
        self::assertResponseStatusCodeSame(404);

        $this->requete($client, '/catalogue?page=0');
        self::assertResponseStatusCodeSame(404);
    }

    public function testPagination(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        ProductFactory::createMany(15, ['category' => $alto]);

        $crawler = $this->requete($client, '/catalogue');
        self::assertCount(12, $crawler->filter('.carte'));
        self::assertSelectorExists('.pagination');

        $crawler = $this->requete($client, '/catalogue?page=2');
        self::assertResponseIsSuccessful();
        self::assertCount(3, $crawler->filter('.carte'));

        $this->requete($client, '/catalogue?page=3');
        self::assertResponseStatusCodeSame(404);
    }

    public function testDetailParUuidAfficheLePrixFormate(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        $produit = ProductFactory::createOne([
            'category' => $alto,
            'name' => 'Selmer Mark VI',
            'brand' => 'Selmer Paris',
            'priceInCents' => 125000,
            'itemCondition' => ProductCondition::Vintage,
            'manufactureYear' => 1966,
            'stock' => 1,
        ]);

        $this->requete($client, '/produit/'.$produit->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Selmer Mark VI');
        self::assertSelectorTextContains('.detail__prix', '1'.self::NB.'250,00'.self::NB.'€');
        self::assertSelectorTextContains('.detail', 'Vintage');
        self::assertSelectorTextContains('.detail', 'Pièce unique');
        self::assertSelectorTextContains('.fil-ariane', 'Saxophones');
    }

    public function testProduitInactifRepond404(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        $produit = ProductFactory::createOne(['category' => $alto, 'active' => false]);

        $this->requete($client, '/produit/'.$produit->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testUuidInvalideOuInconnuRepond404(): void
    {
        $client = $this->client();

        $this->requete($client, '/produit/pas-un-uuid');
        self::assertResponseStatusCodeSame(404);

        $this->requete($client, '/produit/0190f5a0-0000-7000-8000-000000000000');
        self::assertResponseStatusCodeSame(404);
    }

    public function testProduitSansImageUtiliseLImageDeRemplacement(): void
    {
        $client = $this->client();
        [, $alto] = $this->creerArbre();
        $produit = ProductFactory::createOne(['category' => $alto, 'imageFilename' => null]);

        $crawler = $this->requete($client, '/produit/'.$produit->getId());

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('.detail__image img.image-remplacement'));
    }
}
