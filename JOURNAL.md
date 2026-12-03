# Journal entre Claude et Moi

Ce fichier ne doit pas être suivi ni modifié par Claude

[Retour au README](README.md)

## Etape 1

 branch `feature/01-choice-instruments/`

### Actions

On a rempli le `CLAUDE.md` avec nos choix d'instruments.

Ensuite :

    claude
    Shift+Tab vers manuel
    /context
    /clear
    /init
    => corriger
    -> ok
    -> Modifie PLAN.md car il n'est pas à jour.

## Etape 2

 branch `feature/02-repare-with-doctor`

### Actions

Création du fichier `JOURNAL.md`, qui va lister notre converstation avec Claude

    claude
    /doctor
    => 1. répàre tout
    => 2. Mode Manuel pour le moment
    /clear
    /context

### Etape 3

branch `feature/03-devops-install-docker`

### Actions

    claude
    -> où en sommes nous
    => oui, lance l'agent devops
    ok on commit

### Etape 4

branch `feature/04-install-symfony`

Plan étape 2

### Actions

    claude
    -> Prochaine étape : l'étape 2, le squelette Symfony 7.4 --webapp, avec l'agent dev-symfony
    -> ajoute les liens et commandes dans le README.md

Création d'un fichier de raccourci sous `wsl` (`/home/formaweb/TP-instruments-exemple-classe2`)

```bash
nano ~/.bashrc
# Docker alias
alias dup='docker compose up -d --build'
alias ddo='docker compose down'
alias uphp='docker compose exec php bash'
```

commande `ddo`

    claude
    -> mets le travail en mémoire pour une prochaine session


### Etape 5

Plan étape 3

Branch : feature/05-install-plugin

    claude
    /resume
    /diff
    -> Lance l'étape 3 du plan
    => ok
    
### Etape 6

feature/05-install-plugin

Plan étape 4

    Review your answers
```bash
 │ ● Étape 4, modèle de données : comment représenter la catégorie des produits (clarinettes, saxophones, becs, anches…) ?
   → Entité hiérarchique
 ● Quels états proposer pour un produit (champ itemCondition) ?
   → new, used, vintage (Recommandé)
 │ ● Remplacer ou supprimer l'image d'un produit doit-il effacer l'ancien fichier ? (Si oui, les commandes passées peuvent perdre leur image.)
   → Ne pas effacer (Recommandé)
 │ ● Acceptez-vous le reste des recommandations : commande réservée aux clients connectés, adresse saisie à la commande et figée dedans, prix TTC sans frais de port ni TVA détaillée, UUIDv7 pour toutes les entités ?
   → Oui, tout accepter (Recommandé)
```

    -> ok

## Etape 7

branch `feature/07-test-datas-models`

    claude
    => Lance l'étape 5 avec l'agent testeur

## Etape 8

branch `feature/08-layout-base`

    claude 
    => Lance l'étape 6 avec l'agent dev-symfony
    -> ok
    -> où en est l'agent ?
    => Lance les deux corrections avec dev-symfony
    -> Enregistre en mémoire l'état actuel pour une prochaine session

commit de reprise