# Étape 2 : squelette Symfony 7.4 LTS (webapp)

- **Date** : 2026-12-01 15:30
- **Branche** : feature/04-install-symfony

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, mise à jour de `PLAN.md` et `.claude/MEMORY.md`, rédaction de la fiche |
| dev-symfony | sonnet | génération du squelette 7.4 `webapp` dans le conteneur `php`, configuration `.env`, ajout de `strict_types` — terminé |
| verificateur | haiku | PHPUnit, linters, page d'accueil, connexion BDD, intégrité de `compose.yaml` — OK |

**Échecs et reprises** : `doctrine:query:sql` n'existe plus avec DBAL 4 ; remplacé par `dbal:run-sql "SELECT 1"`.

## Fichier(s) modifié(s)

<!-- Fichiers générés par Symfony Flex regroupés par dossier (liste trop longue). -->
- `.gitignore` — modifié (fusion des entrées Symfony, aucune supprimée)
- `.env` — créé
- `.env.dev` — créé
- `.env.test` — créé
- `.editorconfig` — créé
- `composer.json` — créé
- `composer.lock` — créé
- `symfony.lock` — créé
- `importmap.php` — créé
- `phpunit.dist.xml` — créé
- `bin/` (`console`, `phpunit`) — créé
- `config/` (packages, routes, `services.yaml`, `bundles.php`, `preload.php`, `reference.php`) — créé
- `public/index.php` — créé
- `src/Kernel.php`, `src/Controller/` — créé
- `templates/` — créé
- `assets/` — créé
- `migrations/` (vide) — créé
- `tests/bootstrap.php` — créé
- `translations/` — créé
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-01_15-30_Squelette-Symfony-7-4.md` — créé

## Résumé des changements

- `composer create-project symfony/skeleton:"7.4.*"` dans `/tmp/sf` du conteneur, copie sans écrasement (`cp -rn`) vers `/var/www/html`, puis `composer install` et `composer require webapp`.
- Recettes Docker de Flex désactivées avant `webapp` (`composer config --json extra.symfony.docker false`) : `compose.yaml` et `docker/` intacts, pas de `compose.override.yaml`.
- `.env` : `DATABASE_URL` MariaDB (`serverVersion=11.4.14-MariaDB`, `utf8mb4`) et `MAILER_DSN=smtp://mailer:1025` (remplacent PostgreSQL et `null://null`). Pas de `.env.local`.
- `declare(strict_types=1);` ajouté à `src/Kernel.php`, `public/index.php`, `bin/console`, `tests/bootstrap.php`, `config/bundles.php`, `config/preload.php`, `importmap.php` (sauf `config/reference.php`, régénéré par Symfony).
- `PLAN.md` : cases de l'étape 2 cochées.

## Raison

Étape 2 de `PLAN.md` : socle Symfony 7.4 LTS pour les étapes suivantes, sans toucher à la stack Docker de l'étape 1.

## Vérification

Verdict `verificateur` : **OK** — `lint:container`, `lint:twig templates/` (1 fichier), `lint:yaml config/` (24 fichiers) OK ; `bin/phpunit` exit 0, « No tests executed » (aucun test encore, PHPUnit 13.4.8) ; `about` : Symfony 7.4.25 LTS, dev ; http://localhost:8000 → 404 avec « Welcome to Symfony » (attendu) ; `dbal:run-sql "SELECT 1"` OK ; `compose.yaml`/`docker/` inchangés ; `strict_types` présent ; `.env.local`, `vendor`, `var` ignorés.

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire » (squelette coché), « Points ouverts » (écart `serverVersion` 11.4.0 / 11.4.14, transport Messenger, contournement Bash Windows ↔ WSL).

## Message de commit proposé

```
feat: générer le squelette Symfony 7.4 LTS (webapp) et configurer MariaDB/Mailpit
```
