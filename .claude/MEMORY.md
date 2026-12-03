# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

- **2026-12-03 12:09** — Branche `feature/08-layout-base`, dernier commit `9bd4001` (« Layout de base »), copie de travail propre : étapes 0 à 6 commitées par le stagiaire. Catalogue public : `/`, `/catalogue`, `/catalogue/{slug}`, `/produit/{uuid}`, filtre Twig `|prix`, composant `MenuCategories`, miniatures Liip ; 48 tests verts. Fiches `documentation-dev/` à jour jusqu'à `2026-12-03_11-45`.
  **Prochaine action, en attente du feu vert du stagiaire** : confier à `dev-symfony` (puis `verificateur`) deux corrections avant l'étape 7 : (1) retirer `readonly` des `id` `Uuid` des entités (sans setter) pour supprimer le risque d'erreurs 500 à la ré-hydratation lazy ; (2) déplacer la logique de `HomeController` dans un service. Ensuite : étape 7 (authentification, `dev-symfony` → `auditeur-securite`).
  **MCP Google Stitch** : demandé par le stagiaire, non installé (clé d'API nécessaire). Commande donnée, à lancer par le stagiaire hors de la conversation : `claude mcp add stitch --transport http https://stitch.googleapis.com/mcp --header "X-Goog-Api-Key: <clé>" --scope user`, puis vérifier avec `/mcp`. Ne jamais mettre la clé dans le dépôt.
- **2026-12-03 11:24** — Branche `feature/07-test-datas-models`. Étapes 0 à 5 de `PLAN.md` terminées. Données de démo : `doctrine:fixtures:load -n` charge `AppStory` (3 familles, 12 sous-catégories, 49 produits, 6 utilisateurs dont `admin@example.com` / `client@example.com`, mot de passe de dev `password`, 6 paniers `cart`) ; images de substitution dans `fixtures/images/` ; 30 tests verts. Fiches `documentation-dev/` à jour jusqu'à `2026-12-03_11-24`. Prochaine étape : étape 6 (catalogue, front public, agent `dev-symfony`).
- **2026-12-03 11:09** — Branche `feature/06-datas-model`. Étapes 0 à 4 de `PLAN.md` terminées. Stack : Symfony 7.4.25 LTS, PHP 8.5.13, bundles Vich 3.0, Liip 2.19, EasyAdmin 5.10 (pas de Dashboard), UX Twig/Live/Turbo 3.8, Workflow 7.4 (`order_process` non créé), fixtures 4.3 + Foundry 2.17. Modèle (ADR 0001 accepté) : `Category` hiérarchique, `Product`, `User`, `Order`, `OrderItem`, enums `OrderStatus` / `ProductCondition` ; migration `Version20261203095955` appliquée en dev et en test (`app_test`) ; 23 tests verts ; factories minimales `CategoryFactory`, `ProductFactory`. Fiches `documentation-dev/` à jour jusqu'à `2026-12-03_11-09`. Prochaine étape : étape 5 (données de démo, agent `testeur` : factories `User`/`Order`, story avec l'arborescence de l'ADR).

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-12-01)
- [x] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony` (2026-12-01)
- [x] Installer les bundles de la stack (Vich, Liip, EasyAdmin 5, Symfony UX, Workflow, fixtures + Foundry) — agent `dev-symfony` (2026-12-03)
- [x] Modèle de données (ADR 0001), migration initiale et tests — agents `architecte`, `dev-symfony`, `migrations`, `testeur`, `debogueur` (2026-12-03)
- [x] Données de démo (factories, story Foundry, images de substitution) — agent `testeur` (2026-12-03)
- [x] Catalogue public (layout, accueil, liste, fiche produit, miniatures) — agent `dev-symfony` (2026-12-03)
- [ ] Rédiger `docs/devops/docker-setup.md` (inclure la commande GRANT `app_test%` pour les postes existants) et `docs/architecture/overview.md` — agent `redacteur-docs`
- [ ] Mettre en place la CI GitHub Actions (préproduction)

## Décisions

- Fixtures de démo : `doctrine/doctrine-fixtures-bundle` + `zenstruck/foundry` (2026-11-26).
- Poste de dev : PHP 8.4 minimum, Composer et Symfony CLI aussi installés dans WSL pour l'outillage local ; le projet s'exécute toujours dans Docker (commandes via `docker compose exec php`, pas de `symfony serve`) (2026-11-27).
- Traçabilité : la session principale (jamais un sous-agent) rédige une fiche `documentation-dev/` par action ou enchaînement, selon `_modele.md`, à partir des comptes rendus « Fin de mission » normalisés des agents ; `redacteur-docs` se limite à `docs/` et `README.md` (2026-11-30).

- Famille d'instruments : **Clarinettes et Saxophones** (instruments et matériel associé) (README, 2026-12-01).
- Public cible : passionnés de musique et collectionneurs d'instruments rares (README, 2026-12-01).
- Langues de la future traduction : anglais, néerlandais (README, 2026-12-01).
- **Acceptée par le stagiaire** — Modèle de données (ADR 0001, `docs/architecture/database-schema.md`) : entités `Category` (hiérarchique auto-référencée, 2 niveaux max, `parent` `RESTRICT`, slug unique global, produits sur les feuilles uniquement), `Product` (états `new`/`used`/`vintage`), `User` (table `app_user`), `Order` (table `customer_order`, référence `CS-AAAAMMJJ-XXXXXX`, adresse embarquée `ShippingAddress`), `OrderItem` (`readOnly`, snapshot) ; UUIDv7 partout (`BINARY(16)`) ; enums `OrderStatus` / `ProductCondition` en `VARCHAR(20)` ; montants `INT UNSIGNED` en centimes TTC ; marking store `method` sur `status` avec `setStatus()` `@internal` ; Vich `delete_on_update`/`delete_on_remove` à `false` (2026-12-03).

## Points ouverts

- `DATABASE_URL` injecté par `compose.yaml` (prime sur `.env`) indique `serverVersion=11.4.0-MariaDB` alors que `.env` indique `11.4.14-MariaDB` : à harmoniser (sans impact fonctionnel).
- `symfony/messenger` (webapp) en transport `doctrine://default?auto_setup=0` : table `messenger_messages` incluse dans la migration initiale ; usage réel à décider (emails asynchrones ?) à l'étape 10.
- Outillage : depuis le Bash Windows, `$VAR`, `$?` et chemins `/tmp` sont altérés dans `wsl.exe ... bash -lc` ; utiliser `MSYS_NO_PATHCONV=1` ou un script `.sh` exécuté côté WSL (obligatoire pour lire un code de sortie, ex. PHPUnit).
- Doctrine : lier un UUID en DQL avec `setParameter('x', $entite->getId(), UuidType::NAME)` (ou `toBinary()` + `ArrayParameterType::BINARY` pour un `IN`) ; lier l'entité sans type compare une chaîne à `BINARY(16)` et ne trouve rien (bug corrigé dans `ProductRepository`, 2026-12-03).
- `tests/Unit/Entity/OrderItemTest.php` appelle `setStatus()` directement pour préparer un état (toléré tant que le workflow n'existe pas) : le remplacer par une transition `order_process` à l'étape 9, et étendre le garde-fou statique à `tests/`.
- MariaDB : droits `app_test%` accordés via `docker/mariadb/init/01-test-database.sh` (volume neuf uniquement, non testé sur poste vierge) ; poste existant : GRANT en root une fois (commande dans la fiche `documentation-dev/2026-12-03_11-09`).
- Docker : tag `axllent/mailpit:latest` non épinglé, `php:8.5-fpm` non épinglé à une version mineure ; phpMyAdmin connecté en root (acceptable en dev uniquement).
- **En attente du stagiaire** : `.claude/settings.local.json` n'est pas ignoré par git (proposé : l'ajouter au `.gitignore`, ne pas le commiter).
- **En attente du stagiaire** : dans la note WSL du « Récapitulatif » de `README.md`, l'exemple de préfixe Windows contient `docker compose ps` au lieu d'un `...` générique (correction proposée).
- Symfony Flex retire `declare(strict_types=1);` de `config/bundles.php` et `importmap.php` à chaque recette : le rétablir après chaque `composer require`. Les recettes contrib (Vich, Liip) ne s'appliquent pas automatiquement : configuration à faire à la main.
- Fixtures : la purge par défaut échoue sur la FK auto-référencée `category.parent_id` (RESTRICT) ; `App\DataFixtures\PurgerSansContrainte` (`FOREIGN_KEY_CHECKS` à 0, spécifique MySQL/MariaDB) la remplace, déclaré dans `config/services.yaml` sous `when@dev` / `when@test` uniquement (le bundle de fixtures n'existe pas en prod).
- Slugs produit non uniques (cosmétiques) : les URL produit doivent utiliser l'UUID (étape 6). Le panier de démo de `client@example.com` retrouve ses produits par préfixe de nom dans `AppStory` : garder la cohérence si le catalogue de démo change.
- **Risque transversal** : les `id` des entités sont `readonly Uuid` ; Doctrine ORM (`ReadonlyAccessor`) lève « Attempting to change readonly property ...::$id » quand un objet chargé en lazy est ré-hydraté par une autre requête (deux `Uuid` égaux mais instances différentes, comparés avec `!==`). Contournement actuel : jointures `addSelect` des relations dans les requêtes produits et `#[MapEntity(expr: ...)]`. Correction durable proposée : retirer `readonly` des `id` (sans setter). À trancher avant les étapes 7 à 9 (`Order::$user`, `OrderItem::$product`, panier).
- `HomeController` appelle directement trois méthodes de repository : à déplacer dans un service (CLAUDE.md §5.1, remarque `verificateur` étape 6).
- Liip : miniatures servies par nginx via `try_files` ; ajout facultatif d'un `location /media/cache/ { expires 7d; ... }` (agent `devops`). `default_locale` passé à `fr` : à revoir lors de l'ajout de l'anglais et du néerlandais.
- `JOURNAL.md` est tenu par le stagiaire : Claude ne le modifie jamais.
