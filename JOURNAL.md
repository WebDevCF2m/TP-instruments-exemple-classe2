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

    claude
    /resume
    /diff
    -> Lance l'étape 3 du plan
    
### Etape 6

Plan étape 4


