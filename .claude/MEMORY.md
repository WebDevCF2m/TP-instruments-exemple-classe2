# Mémoire du projet

Mémoire partagée et versionnée : décisions, préférences, points ouverts. À mettre à jour à la fin de chaque tâche significative.

## Point de reprise

- **2026-12-01 16:03** — Branche `feature/04-install-symfony` (dernier commit `874929c`, travail des étapes 1-2 et du README commité par le stagiaire). Étapes 0, 1 (stack Docker) et 2 (squelette Symfony) de `PLAN.md` terminées. Symfony 7.4.25 LTS `webapp` installé dans le conteneur `php` (PHP 8.5.13, PHPUnit 13.4.8) ; `.env` réglé sur MariaDB 11.4 et Mailpit ; page « Welcome to Symfony » sur http://localhost:8000 ; linters OK ; aucun test écrit. Recettes Docker de Flex désactivées (`extra.symfony.docker: false`). `README.md` : bloc « Récapitulatif » en tête (images Docker + liens Docker Hub, URLs locales, commandes par thème). Fiches `documentation-dev/` à jour jusqu'à `2026-12-01_15-36`. Prochaine étape : étape 3 (installation des bundles : Vich, Liip, EasyAdmin 5, Symfony UX, fixtures + Foundry), après réponse du stagiaire aux « Points ouverts » marqués « en attente ».

## À faire

- [x] Créer la stack Docker de dev (`compose.yaml` : `nginx`, `php` 8.5-fpm, `database` MariaDB 11.4, `phpmyadmin`, `mailer` Mailpit) — agent `devops` (2026-12-01)
- [x] Générer le squelette Symfony 7.4 LTS `--webapp` — agent `dev-symfony` (2026-12-01)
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
- `DATABASE_URL` injecté par `compose.yaml` (prime sur `.env`) indique `serverVersion=11.4.0-MariaDB` alors que `.env` indique `11.4.14-MariaDB` : à harmoniser (sans impact fonctionnel).
- `symfony/messenger` (webapp) en transport `doctrine://default?auto_setup=0` : à reconsidérer à l'étape 3 ou 4.
- Outillage : depuis le Bash Windows, `$VAR` et chemins `/tmp` sont altérés dans `wsl.exe ... bash -lc` ; utiliser `MSYS_NO_PATHCONV=1` ou un script exécuté côté WSL.
- Docker : tag `axllent/mailpit:latest` non épinglé, `php:8.5-fpm` non épinglé à une version mineure ; phpMyAdmin connecté en root (acceptable en dev uniquement).
- **En attente du stagiaire** : `.claude/settings.local.json` n'est pas ignoré par git (proposé : l'ajouter au `.gitignore`, ne pas le commiter).
- **En attente du stagiaire** : dans la note WSL du « Récapitulatif » de `README.md`, l'exemple de préfixe Windows contient `docker compose ps` au lieu d'un `...` générique (correction proposée).
- `JOURNAL.md` est tenu par le stagiaire : Claude ne le modifie jamais.
