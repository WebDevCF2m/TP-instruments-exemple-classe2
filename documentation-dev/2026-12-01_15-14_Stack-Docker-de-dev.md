# Étape 1 : stack Docker de dev

- **Date** : 2026-12-01 15:14
- **Branche** : feature/03-devops-install-docker

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, mise à jour de `PLAN.md` et `.claude/MEMORY.md`, rédaction de la fiche |
| devops | sonnet | création de la stack Docker (5 services), build et démarrage, vérifications HTTP — terminé |
| verificateur | haiku | contrôle de la stack (config, services, extensions, ports, connexion MariaDB) — OK |

**Échecs et reprises** : premier build `devops` en échec — `docker-php-ext-install opcache` plante sous PHP 8.5 (`cp: cannot stat 'modules/*'`) car OPcache y est intégré d'office ; retiré de la liste d'installation (commentaire dans le Dockerfile), OPcache reste actif.

## Fichier(s) modifié(s)

- `compose.yaml` — créé
- `docker/php/Dockerfile` — créé
- `docker/php/conf.d/dev.ini` — créé
- `docker/nginx/default.conf` — créé
- `PLAN.md` — modifié
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-01_15-14_Stack-Docker-de-dev.md` — créé

## Résumé des changements

- `compose.yaml` (projet `ecommerce-sandbox`) : `nginx` (1.27-alpine, port 8000, dépôt monté en lecture seule), `php` (build local, UID/GID hôte 1000 par défaut, `DATABASE_URL` et `MAILER_DSN=smtp://mailer:1025` injectés), `database` (MariaDB 11.4, volume nommé `database_data`, healthcheck), `phpmyadmin` (port 8080), `mailer` (Mailpit, port 8025, SMTP 1025 interne). Variables par défaut via `${VAR:-défaut}`, aucun `.env` créé.
- `docker/php/Dockerfile` : `php:8.5-fpm`, extensions `intl`, `pdo_mysql`, `zip`, `gd` (freetype, jpeg, webp), Composer 2 depuis l'image officielle, utilisateur `app` non root aligné sur l'UID WSL.
- `docker/php/conf.d/dev.ini` : memory_limit 512M, fuseau Europe/Paris, affichage des erreurs, OPcache avec revalidation.
- `docker/nginx/default.conf` : racine `public/`, front controller Symfony, `/uploads/` servi directement, autres `.php` en 404.
- `PLAN.md` : cases de l'étape 1 cochées, mention « Étape 1 terminée ».

## Raison

Étape 1 de `PLAN.md` : disposer de la stack de dev conteneurisée (séparation nginx / php-fpm) avant de générer le squelette Symfony.

## Vérification

Verdict `verificateur` : **OK** pour l'infrastructure — `docker compose config -q` OK ; 5 services up (`database`, `mailer` healthy) ; PHP 8.5.13 avec gd, intl, pdo_mysql, zip, OPcache ; Composer 2.11.3 ; HTTP 8000 → 404 attendu (pas de Symfony, mais php-fpm atteint), 8080 → 200, 8025 → 200 ; connexion PDO à MariaDB 11.4.14 OK. Linters Symfony et PHPUnit : non exécutables (squelette absent), à revérifier à l'étape 2.

## Mémoire

`.claude/MEMORY.md` mis à jour : « Point de reprise », « À faire » (stack Docker cochée), « Points ouverts » (variables `DATABASE_URL`/`MAILER_DSN` à aligner à l'étape 2, tag Mailpit non épinglé, phpMyAdmin en root).

## Message de commit proposé

```
feat: ajouter la stack Docker de dev (nginx, php 8.5-fpm, MariaDB 11.4, phpMyAdmin, Mailpit)
```
