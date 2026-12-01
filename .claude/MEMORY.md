# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

- **2026-12-01** — Branche `feature/03-devops-install-docker`. Étape 1 de `PLAN.md` terminée : stack Docker de dev créée et démarrée (`compose.yaml`, `docker/php/Dockerfile`, `docker/php/conf.d/dev.ini`, `docker/nginx/default.conf`) ; 5 services up, `database` et `mailer` healthy, PHP 8.5.13, Composer 2.11.3, MariaDB 11.4.14. Démarrage depuis WSL : `docker compose up -d --build` (HOST_UID/HOST_GID = 1000 par défaut). Aucun squelette Symfony (http://localhost:8000 répond 404, attendu), aucun test. Prochaine étape : étape 2 (squelette Symfony 7.4 `--webapp`, agent `dev-symfony`).

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-12-01)
- [ ] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony`
- [ ] Installer les bundles de la stack (Vich, Liip, EasyAdmin 5, Symfony UX, fixtures + Foundry)
- [ ] Rédiger `docs/devops/docker-setup.md` et `docs/architecture/overview.md` — agent `redacteur-docs`
- [ ] Mettre en place la CI GitHub Actions (préproduction)

## Décisions

- Fixtures de démo : `doctrine/doctrine-fixtures-bundle` + `zenstruck/foundry` (2026-11-26).
- Poste de dev : PHP 8.4 minimum, Composer et Symfony CLI aussi installés dans WSL pour l'outillage local ; le projet s'exécute toujours dans Docker (commandes via `docker compose exec php`, pas de `symfony serve`) (2026-11-27).
- Traçabilité : la session principale (jamais un sous-agent) rédige une fiche `documentation-dev/` par action ou enchaînement, selon `_modele.md`, à partir des comptes rendus « Fin de mission » normalisés des agents ; `redacteur-docs` se limite à `docs/` et `README.md` (2026-11-30).

- Famille d'instruments : **Clarinettes et Saxophones** (instruments et matériel associé) (README, 2026-12-01).
- Public cible : passionnés de musique et collectionneurs d'instruments rares (README, 2026-12-01).
- Langues de la future traduction : anglais, néerlandais (README, 2026-12-01).

## Points ouverts

- Catégorie / type d'instrument comme entité distincte de `Product` : à décider à l'étape 4.
- Étape 2 : `DATABASE_URL` et `MAILER_DSN` sont déjà injectés par `compose.yaml` dans le conteneur `php` (ils priment sur `.env`) ; aligner `.env` / `.env.local` de Symfony en conséquence.
- Docker : tag `axllent/mailpit:latest` non épinglé ; phpMyAdmin connecté en root (acceptable en dev uniquement).
