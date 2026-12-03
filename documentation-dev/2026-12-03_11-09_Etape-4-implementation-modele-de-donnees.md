# Étape 4 : implémentation du modèle de données

- **Date** : 2026-12-03 11:09
- **Branche** : feature/06-datas-model

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus (Opus 5.5) | orchestration, arbitrages (Messenger dans la migration initiale, appel `setStatus()` toléré en test), mise à jour de `PLAN.md` et `.claude/MEMORY.md`, rédaction de la fiche |
| dev-symfony | sonnet | entités, embeddable, enums, repositories, `security.yaml`, options Vich — terminé |
| migrations | sonnet | migration initiale générée, relue, appliquée, aller-retour testé — terminé |
| testeur | sonnet | 23 tests (unitaires, validations, garde-fous, intégration) et factories minimales — terminé, a révélé un bug |
| devops | sonnet | droits MariaDB de l'utilisateur `app` sur `app_test%` (script d'init + GRANT sur le volume existant) — terminé |
| debogueur | opus | bug de liaison UUID dans `ProductRepository` corrigé ; faux problème de code de sortie PHPUnit écarté — terminé |
| verificateur | haiku | contrôle final — KO strict sur un seul point (appel `setStatus()` dans un test), tout le reste OK ; accepté par la session principale |

**Échecs et reprises** :
- `dev-symfony` : premier `cache:clear` en échec (`User::eraseCredentials()` manquant, encore exigé par `UserInterface` en 7.4) ; ajouté.
- `testeur` : l'utilisateur MariaDB `app` n'avait aucun droit sur `app_test` (erreur 1044) ; tests d'intégration d'abord ignorés, puis `devops` a accordé les droits et `testeur` a retiré son contournement de `phpunit.dist.xml`.
- `testeur` : 2 tests d'intégration en échec, `findActiveByCategory()` renvoyant toujours un tableau vide. Cause prouvée par `debogueur` : l'ORM lie l'identifiant de l'entité (`UuidV7`) en `ParameterType::STRING` (36 caractères) face à une colonne `BINARY(16)`. Correctif : `setParameter('category', $category->getId(), UuidType::NAME)`.
- Code de sortie PHPUnit apparemment à 0 malgré des échecs : erreur de mesure (`$?` altéré par le passage Bash Windows → `wsl.exe`). Mesuré par script `.sh` côté WSL : 1 en cas d'échec, 0 si vert.
- `verificateur` : KO sur le critère « aucun `->setStatus(` hors `Order.php` » à cause de `tests/Unit/Entity/OrderItemTest.php:74` (préparation d'état d'un test unitaire). La règle de `CLAUDE.md` vise le code applicatif et le workflow n'existe pas encore : toléré, à remplacer par une transition à l'étape 9.

## Fichier(s) modifié(s)

- `src/Enum/OrderStatus.php`, `src/Enum/ProductCondition.php` — créés
- `src/Entity/Embeddable/ShippingAddress.php` — créé
- `src/Entity/Category.php`, `Product.php`, `User.php`, `Order.php`, `OrderItem.php` — créés
- `src/Repository/CategoryRepository.php`, `ProductRepository.php`, `UserRepository.php`, `OrderRepository.php`, `OrderItemRepository.php` — créés
- `src/Factory/CategoryFactory.php`, `src/Factory/ProductFactory.php` — créés (minimales)
- `config/packages/security.yaml` — modifié (provider entité `User` sur `email`)
- `config/packages/vich_uploader.yaml` — modifié (`delete_on_update` / `delete_on_remove` à `false`)
- `migrations/Version20261203095955.php` — créé
- `tests/Unit/Entity/OrderItemTest.php`, `ProductTest.php`, `ValidationTest.php` — créés
- `tests/Unit/Garde/GardeFousStatiquesTest.php` — créé
- `tests/Integration/Repository/CatalogueRepositoryTest.php` — créé
- `docker/mariadb/init/01-test-database.sh` — créé
- `compose.yaml` — modifié (montage `./docker/mariadb/init` dans `/docker-entrypoint-initdb.d`, lecture seule)
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-03_11-09_Etape-4-implementation-modele-de-donnees.md` — créé

## Résumé des changements

- Modèle conforme à l'ADR 0001 : `Category` hiérarchique (2 niveaux, `parent` RESTRICT, callbacks de validation), `Product` (Vich, `findActiveByCategory()` famille + sous-catégories), `User` (table `app_user`, provider de sécurité), `Order` (table `customer_order`, `setStatus()` `@internal`, `addItem()` limité au statut `cart`), `OrderItem` (`readOnly`, snapshot). UUIDv7 partout, montants `INT UNSIGNED`.
- Écarts assumés par `dev-symfony` : le constructeur d'`Order` exige `User`, référence et `ShippingAddress` (colonnes NOT NULL : la commande sera créée au checkout) ; année de fabrication validée dans le callback de `Product` ; `setPaymentReference()` / `setPaidAt()` ajoutés pour l'étape 10.
- Migration initiale : 6 tables (dont `messenger_messages`, nécessaire au transport Doctrine), FK et index conformes au schéma, `down()` symétrique.
- Base de test `app_test` créée et migrée ; script d'init pour les nouveaux postes. Postes déjà installés : `docker compose exec -T database sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "GRANT ALL PRIVILEGES ON \`app\_test%\`.* TO \"app\"@\"%\"; FLUSH PRIVILEGES;"'`.

## Raison

Étape 4 de `PLAN.md` : disposer du modèle de données validé (ADR 0001) et de son schéma en base, testé, avant les données de démo (étape 5) et les fonctionnalités.

## Vérification

Verdict `verificateur` : **KO strict sur un point toléré** (voir ci-dessus), tout le reste **OK** : `bin/phpunit` 23 tests, 42 assertions, code de sortie 0 (mesuré par script WSL) ; `cache:clear`, `lint:container`, `lint:twig` (1 fichier), `lint:yaml` (32 fichiers) OK ; `doctrine:schema:validate` dev et test synchronisés ; 1 migration exécutée, 0 en attente ; `php -l` et `strict_types` OK sur 25 fichiers ; aucun `float` ; http://localhost:8000 → 404 attendu ; `docker compose config -q` OK, `database` healthy. Script d'init MariaDB non testé sur un volume neuf (pour préserver le volume existant).

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire », « Points ouverts » (liaison UUID typée, mesure du code de sortie via WSL, `setStatus()` en test à remplacer à l'étape 9, script d'init MariaDB à valider sur poste vierge, commande GRANT pour postes existants).

## Message de commit proposé

```
feat: modèle de données (catégories hiérarchiques, produits, utilisateurs, commandes), migration initiale et tests
```
