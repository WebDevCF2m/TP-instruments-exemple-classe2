# README : récapitulatif des images Docker et des commandes

- **Date** : 2026-12-01 15:36
- **Branche** : feature/04-install-symfony

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | orchestration, relecture, rédaction de la fiche |
| redacteur-docs | haiku | ajout du bloc « Récapitulatif » en tête de `README.md` — terminé |

**Échecs et reprises** : aucun

## Fichier(s) modifié(s)

- `README.md` — modifié (98 lignes ajoutées, aucune supprimée)
- `documentation-dev/2026-12-01_15-36_README-recapitulatif-Docker-et-commandes.md` — créé

## Résumé des changements

- Nouveau bloc « ## Récapitulatif » après le lien vers `JOURNAL.md`, avant « ## Projet instruments de musique » (contenu existant intact).
- « Images Docker » : tableau service / image et tag / rôle / port / lien Docker Hub (`nginx:1.27-alpine`, `php:8.5-fpm` via `docker/php/Dockerfile`, `composer:2`, `mariadb:11.4`, `phpmyadmin:5`, `axllent/mailpit:latest`) et URLs locales 8000, 8080, 8025.
- « Commandes disponibles » : note WSL, puis blocs Docker, PHP/Composer, Symfony Console, Base de données/Doctrine, Qualité/tests, Workflow. Commandes vérifiées via `bin/console list` ; `doctrine:fixtures:load` et `workflow:dump` signalées comme disponibles à partir des étapes ultérieures de `PLAN.md`.

## Raison

Demande du stagiaire : disposer en tête du `README.md` des liens vers les images Docker et des commandes utilisables, sans ouvrir `compose.yaml`.

## Vérification

Sans objet (documentation uniquement). Liens Docker Hub contrôlés d'après les noms d'image réels (format, pas d'accès réseau).

## Mémoire

Inchangé.

## Message de commit proposé

```
docs: ajouter un récapitulatif des images Docker et des commandes en tête de README
```
