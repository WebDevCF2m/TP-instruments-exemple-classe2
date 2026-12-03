# Étape 5 : données de démo (Foundry)

- **Date** : 2026-12-03 11:24
- **Branche** : feature/07-test-datas-models

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus (Opus 5.5) | orchestration, correction de `config/services.yaml` (purgeur limité à dev/test), mise à jour de `PLAN.md` et `.claude/MEMORY.md`, rédaction de la fiche |
| testeur | sonnet | factories, story de démo, `AppFixtures`, purgeur, images de substitution, test des invariants — terminé |
| verificateur | haiku | lints (dont conteneur en prod), double chargement des fixtures, comptes SQL, images, PHPUnit, `strict_types`, garde-fous — OK |

**Échecs et reprises** :
- `doctrine:fixtures:load` : « Could not find any fixture services » (les `#[AsFixture]` de Foundry ne servent qu'à `foundry:load-stories`) ; `AppFixtures` appelle désormais `AppStory::load()`.
- Second chargement en échec à la purge : le DELETE de `category` viole la clé étrangère auto-référencée `parent_id` (RESTRICT) ; `--purge-with-truncate` échoue aussi. `testeur` a créé `PurgerSansContrainte` (`FOREIGN_KEY_CHECKS` à 0 pendant la purge), qui remplace la fabrique de purge du bundle.
- La session principale a constaté que cette surcharge était déclarée pour tous les environnements dans `config/services.yaml`, alors que le bundle de fixtures n'est pas installé en production : déplacée sous `when@dev` / `when@test`. `lint:container` en `APP_ENV=prod` vérifié OK.

## Fichier(s) modifié(s)

- `src/Factory/CategoryFactory.php`, `src/Factory/ProductFactory.php` — modifiés
- `src/Factory/UserFactory.php`, `src/Factory/OrderFactory.php` — créés
- `src/Story/AppStory.php` — modifié
- `src/DataFixtures/AppFixtures.php` — modifié
- `src/DataFixtures/PurgerSansContrainte.php` — créé
- `config/services.yaml` — modifié (purgeur, dev/test uniquement)
- `config/packages/zenstruck_foundry.yaml` — modifié (`faker.locale: fr_FR`)
- `fixtures/generer-images.php` — créé
- `fixtures/images/*.jpg` (12 fichiers, 24 à 30 Ko) — créés
- `tests/Integration/Story/AppStoryTest.php` — créé (7 tests)
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-03_11-24_Etape-5-donnees-de-demo.md` — créé

## Résumé des changements

- Story : 3 familles (Clarinettes, Saxophones, Accessoires) et 12 sous-catégories conformes à l'ADR 0001 (slugs préfixés par le parent) ; 49 produits sur les sous-catégories uniquement, marques réelles, prix en centimes de 590 à 1 250 000, pièces vintage à stock 1, 3 produits inactifs, 4 sans image.
- Comptes de dev : `admin@example.com` (`ROLE_ADMIN`), `client@example.com` (`ROLE_USER`) et 4 clients Faker, mot de passe `password` (`UserFactory::MOT_DE_PASSE_DEV`).
- 6 commandes, toutes au statut `cart` (aucun `setStatus()`), 10 lignes ; le panier de `client@example.com` contient un Yamaha YAS-280 et 2 boîtes d'anches Vandoren.
- Images : visuels de substitution générés par GD (aucun téléchargement), sources versionnées dans `fixtures/images/<slug-sous-categorie>.jpg`, copiées dans `public/uploads/products/` (non versionné) sous un nom déterministe `demo-<hash>-<slug>.jpg` ; régénération : `docker compose exec php php fixtures/generer-images.php`.

## Raison

Étape 5 de `PLAN.md` : disposer d'un catalogue et de comptes réalistes pour développer et démontrer les étapes suivantes (catalogue, panier, back-office).

## Vérification

Verdict `verificateur` : **OK** — `cache:clear`, `lint:container` (dev et prod), `lint:twig`, `lint:yaml` OK ; purgeur actif en dev (`debug:container --tag=doctrine.fixtures.purger_factory`) ; `doctrine:fixtures:load -n` ×2 code 0 ; comptes : 3 racines, 12 sous-catégories, 49 produits, 0 produit sur une racine, 6 utilisateurs, 6 commandes `cart`, 10 lignes ; 45 images copiées, 12 sources < 100 Ko ; `bin/phpunit` 30 tests, 258 assertions, code 0 ; `php -l` et `strict_types` OK sur 30 fichiers ; aucun appel `setStatus()` dans `src/` ; http://localhost:8000 → 404 attendu.
Remarques : l'appel `setStatus()` de `tests/Unit/Entity/OrderItemTest.php` reste à traiter à l'étape 9 ; `.claude/settings.local.json` toujours non ignoré.

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire », « Points ouverts » (purgeur de fixtures, comptes de dev, slugs produit non uniques).

## Message de commit proposé

```
feat: données de démo (factories, story Foundry, images de substitution) et test des invariants
```
