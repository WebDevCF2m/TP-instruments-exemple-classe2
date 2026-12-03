# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

- **2026-12-03 10:56** — Branche `feature/06-datas-model`. Étape 4, conception terminée et acceptée par le stagiaire : `docs/architecture/database-schema.md` et ADR `0001-modele-de-donnees.md` (statut « Accepté »), catégorie hiérarchique à 2 niveaux. Prochaine action : implémentation `dev-symfony` → `migrations` → `testeur` → `verificateur` (plan révisé dans la fiche `documentation-dev/2026-12-03_10-45`).
- **2026-12-03 10:25** — Branche `feature/04-install-symfony` (dernier commit `6b12ac9` ; travail de l'étape 3 non encore commité). Étapes 0 à 3 de `PLAN.md` terminées. Symfony 7.4.25 LTS `webapp` (PHP 8.5.13, PHPUnit 13.4.8) + bundles : Vich 3.0, Liip 2.19 (filtres `product_thumbnail`, `product_large`), EasyAdmin 5.10 (pas de Dashboard), UX Twig/Live 3.8, Turbo 3.8, Workflow 7.4 (`order_process` non créé), fixtures 4.3 + Foundry 2.17 en dev (squelettes `AppFixtures`, `AppStory`). Linters OK ; aucun test écrit. Fiches `documentation-dev/` à jour jusqu'à `2026-12-03_10-25`. Prochaine étape : étape 4 (modèle de données : `architecte` → `dev-symfony` → `migrations` → `verificateur`), décider d'abord de l'entité catégorie / type d'instrument.

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-12-01)
- [x] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony` (2026-12-01)
- [x] Installer les bundles de la stack (Vich, Liip, EasyAdmin 5, Symfony UX, Workflow, fixtures + Foundry) — agent `dev-symfony` (2026-12-03)
- [ ] Rédiger `docs/devops/docker-setup.md` et `docs/architecture/overview.md` — agent `redacteur-docs`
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
- `symfony/messenger` (webapp) en transport `doctrine://default?auto_setup=0` : à reconsidérer à l'étape 3 ou 4.
- Outillage : depuis le Bash Windows, `$VAR` et chemins `/tmp` sont altérés dans `wsl.exe ... bash -lc` ; utiliser `MSYS_NO_PATHCONV=1` ou un script exécuté côté WSL.
- Docker : tag `axllent/mailpit:latest` non épinglé, `php:8.5-fpm` non épinglé à une version mineure ; phpMyAdmin connecté en root (acceptable en dev uniquement).
- **En attente du stagiaire** : `.claude/settings.local.json` n'est pas ignoré par git (proposé : l'ajouter au `.gitignore`, ne pas le commiter).
- **En attente du stagiaire** : dans la note WSL du « Récapitulatif » de `README.md`, l'exemple de préfixe Windows contient `docker compose ps` au lieu d'un `...` générique (correction proposée).
- Symfony Flex retire `declare(strict_types=1);` de `config/bundles.php` et `importmap.php` à chaque recette : le rétablir après chaque `composer require`. Les recettes contrib (Vich, Liip) ne s'appliquent pas automatiquement : configuration à faire à la main.
- `JOURNAL.md` est tenu par le stagiaire : Claude ne le modifie jamais.
