# Étape 3 : installation des bundles

- **Date** : 2026-12-03 10:25
- **Branche** : feature/04-install-symfony

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus (Opus 5.5) | orchestration, ajout de `strict_types` (4 fichiers), contre-vérification, mise à jour de `PLAN.md` et `.claude/MEMORY.md`, rédaction de la fiche |
| dev-symfony | sonnet | installation des bundles dans le conteneur `php`, configuration manuelle de Vich et Liip — terminé |
| verificateur | haiku | lints, PHPUnit, bundles, routes, config Vich/Liip, `.gitignore`, `compose.yaml` — KO mineur (`strict_types` absent de 2 fichiers), puis corrigé et recontrôlé par la session principale |

**Échecs et reprises** :
- `dev-symfony` : un premier `sed` a corrompu `config/bundles.php` (séquences `\U`/`\L` interprétées), d'où des erreurs au `cache:clear` ; fichier réécrit proprement.
- Recettes Flex de `liip/imagine-bundle` et `vich/uploader-bundle` ignorées (dépôt contrib non approuvé) : enregistrement des bundles, configuration et route faits à la main.
- `declare(strict_types=1);` absent de `src/DataFixtures/AppFixtures.php` et `src/Story/AppStory.php` (générés par recette) : ajouté par la session principale.
- Verdict `verificateur` KO : Flex a réécrit `config/bundles.php` et `importmap.php` sans `strict_types` ; rétabli par la session principale, puis `php -l`, `cache:clear`, `lint:container`, `lint:yaml` et HTTP recontrôlés : OK.

## Fichier(s) modifié(s)

- `composer.json`, `composer.lock`, `symfony.lock` — modifiés
- `config/bundles.php` — modifié (nouveaux bundles + `strict_types` rétabli)
- `config/reference.php` — modifié (régénéré par Symfony)
- `importmap.php`, `assets/controllers.json` — modifiés (recettes UX ; `strict_types` rétabli dans `importmap.php`)
- `phpunit.dist.xml` — modifié (extension `Zenstruck\Foundry\PHPUnit\FoundryExtension`)
- `.gitignore` — modifié (`/public/uploads/products/*` + `!/public/uploads/products/.gitkeep` ; `/public/media/` conservé)
- `config/packages/twig_component.yaml`, `workflow.yaml`, `zenstruck_foundry.yaml` — créés (recettes)
- `config/packages/vich_uploader.yaml`, `liip_imagine.yaml` — créés (manuels)
- `config/routes/easyadmin.yaml`, `ux_live_component.yaml` — créés (recettes)
- `config/routes/liip_imagine.yaml` — créé (manuel)
- `public/uploads/products/.gitkeep` — créé
- `src/DataFixtures/AppFixtures.php`, `src/Story/AppStory.php` — créés (recettes, squelettes vides)
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-03_10-25_Etape-3-installation-des-bundles.md` — créé

## Résumé des changements

- Installés : `vich/uploader-bundle` 3.0.0, `liip/imagine-bundle` 2.19.0, `easycorp/easyadmin-bundle` 5.10.4, `symfony/ux-twig-component` 3.8.0, `symfony/ux-live-component` 3.8.1, `symfony/workflow` 7.4.24 ; `symfony/ux-turbo` 3.8.0 déjà présent. En `--dev` : `doctrine/doctrine-fixtures-bundle` 4.3.1, `zenstruck/foundry` 2.17.1. Dépendances entraînées : `symfony/uid` (utile pour les UUIDv7), `twig/html-extra`, `jms/metadata`.
- Vich : mapping `products` (driver attribute, `SmartUniqueNamer`, `uri_prefix: /uploads/products`, destination `public/uploads/products`).
- Liip : driver `gd`, filtres `product_thumbnail` (300x300 outbound) et `product_large` (1000x1000 inset), route `_liip_imagine` importée.
- Workflow : paquet seul (`framework.workflows: null`) ; `order_process` non créé (étape 6). EasyAdmin : aucun Dashboard (étape 8).
- `compose.yaml` et `docker/` inchangés, pas de `compose.override.yaml`.

## Raison

Étape 3 de `PLAN.md` : socle de bundles pour les entités, les images produit, le panier Live, le workflow de commande, le back-office et les données de démo.

## Vérification

Verdict `verificateur` : **KO mineur** (`strict_types` absent de `config/bundles.php` et `importmap.php`), tout le reste OK : `cache:clear`, `lint:container`, `lint:twig templates/` (1 fichier), `lint:yaml config/` (32 fichiers), `bin/phpunit` exit 0 (« No tests executed », attendu), `composer validate` OK, 7 bundles enregistrés (fixtures et Foundry en dev/test), routes Liip et Live présentes, config Vich/Liip conforme, http://localhost:8000 → 404 « Welcome to Symfony », `.gitignore` conforme, `compose.yaml`/`docker/` intacts.
Après correction par la session principale : `php -l` OK sur les 2 fichiers, `cache:clear`, `lint:container`, `lint:yaml` OK, HTTP 404 attendu : **OK**.

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire » (bundles cochés), « Points ouverts » (Flex retire `strict_types` de `bundles.php` / `importmap.php`).

## Message de commit proposé

```
feat: installer les bundles (Vich, Liip, EasyAdmin 5, Symfony UX, Workflow, fixtures et Foundry)
```
