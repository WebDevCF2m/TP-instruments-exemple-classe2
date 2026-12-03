# Étape 6 : catalogue public

- **Date** : 2026-12-03 11:45
- **Branche** : feature/08-layout-base

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus (Opus 5.5) | orchestration, mise à jour de `PLAN.md` et `.claude/MEMORY.md`, rédaction de la fiche |
| dev-symfony | sonnet | layout, accueil, liste filtrée et paginée, fiche produit, miniatures, formatage des prix, tests — terminé |
| verificateur | haiku | lints, PHPUnit, `strict_types`, contrôleurs maigres, routes, codes HTTP, miniatures, journal d'erreurs — OK (2 remarques) |

**Échecs et reprises** :
- Première version avec `#[MapEntity]` classique : erreurs 500 sur `/catalogue`, `/catalogue/{slug}` et `/produit/{id}` (« Attempting to change readonly property App\Entity\Category::$id »). Cause trouvée par `dev-symfony` dans `ReadonlyAccessor` de Doctrine ORM : un objet chargé en lazy puis ré-hydraté par une autre requête voit son `id` `readonly` comparé avec `!==` ; deux instances `Uuid` de même valeur sont différentes. Contournement : jointures `addSelect` de `category` et `category.parent` dans les requêtes produits, et `#[MapEntity(expr: ...)]` sur des méthodes de repository dédiées.
- Les tests fonctionnels vident l'EntityManager avant chaque requête (`disableReboot()`), sans quoi l'identity map masquait le bug.

## Fichier(s) modifié(s)

- `src/Controller/HomeController.php`, `CatalogueController.php`, `ProductController.php` — créés
- `src/Dto/CatalogueFiltre.php`, `src/Dto/PageProduits.php` — créés
- `src/Enum/CatalogueTri.php` — créé
- `src/Service/CatalogueService.php`, `src/Service/PrixFormatter.php` — créés
- `src/Twig/CatalogueExtension.php`, `src/Twig/Components/MenuCategories.php` — créés
- `src/Repository/ProductRepository.php`, `src/Repository/CategoryRepository.php` — modifiés
- `templates/base.html.twig` — modifié
- `templates/components/MenuCategories.html.twig`, `templates/components/ProduitImage.html.twig`, `templates/_partials/carte_produit.html.twig`, `templates/home/index.html.twig`, `templates/catalogue/index.html.twig`, `templates/produit/show.html.twig` — créés
- `assets/styles/app.css`, `assets/app.js` — modifiés
- `assets/images/placeholder-instrument.svg` — créé
- `translations/messages.fr.yaml` — créé
- `config/packages/translation.yaml` — modifié (`default_locale: fr`)
- `tests/Functional/Controller/CatalogueTest.php`, `tests/Unit/Twig/PrixFormatterTest.php` — créés
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-03_11-45_Etape-6-catalogue-public.md` — créé

## Résumé des changements

- Routes : `app_home` (`/`), `app_catalogue` (`/catalogue`), `app_catalogue_categorie` (`/catalogue/{slug}`), `app_produit` (`/produit/{id}`, requirement UUID). Query string `page`, `tri` (`nouveautes`, `prix_asc`, `prix_desc`), `etat` (`new`, `used`, `vintage`) via un DTO `#[MapQueryString]` ; valeur invalide ou page hors bornes → 404.
- Layout : `lang="fr"`, lien d'évitement, menu des catégories en composant Twig (une requête), zone flash, CSS maison responsive ; blocs `entete_actions` (étapes 7-8) et `ajout_panier` (étape 8) prévus.
- Accueil : familles et sous-catégories, 4 pièces vintage, 8 nouveautés. Liste : 12 par page (`Paginator` Doctrine), inactifs jamais affichés. Fiche : fil d'Ariane, état traduit, prix « 6 900,00 € » (espaces insécables, calcul entier), disponibilité (Rupture / Pièce unique / En stock), image `product_large`.
- Miniatures Liip `product_thumbnail` / `product_large`, SVG de remplacement pour les produits sans image ; aucune modification nginx nécessaire.

## Raison

Étape 6 de `PLAN.md` : vitrine publique du catalogue, socle des étapes panier (8) et authentification (7).

## Vérification

Verdict `verificateur` : **OK** — `cache:clear`, `lint:container`, `lint:twig` (7 fichiers), `lint:yaml config/ translations/` (33 fichiers) OK ; `bin/phpunit` 48 tests, 317 assertions, code 0 ; `php -l` et `strict_types` OK sur 44 fichiers ; aucun `float` ni `fetch(` applicatif ; routes conformes ; HTTP : `/`, `/catalogue`, `/catalogue/saxophones`, `/catalogue/saxophones-alto`, produit actif → 200 ; catégorie inconnue, `/produit/abc`, page 99, produit inactif → 404 ; chargements successifs sans erreur `readonly` ni 500 ; miniature 200 `image/jpeg`.
Remarques : `HomeController` appelle directement trois méthodes de repository (à déplacer dans un service, CLAUDE.md §5.1) ; `.claude/settings.local.json` toujours non ignoré.

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire », « Points ouverts » (identifiants `readonly Uuid`, `HomeController`, cache navigateur des miniatures, locale par défaut).

## Message de commit proposé

```
feat: catalogue public (layout, accueil, liste filtrée et paginée, fiche produit, miniatures Liip) avec tests
```
