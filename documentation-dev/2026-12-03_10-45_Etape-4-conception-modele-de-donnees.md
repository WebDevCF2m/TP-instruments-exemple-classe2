# Étape 4 : conception du modèle de données (proposition)

- **Date** : 2026-12-03 10:45
- **Branche** : feature/06-datas-model

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus (Opus 5.5) | orchestration, mise à jour du « Point de reprise », rédaction de la fiche |
| architecte | opus | conception du modèle, schéma BDD, ADR 0001 ; puis révision après les choix du stagiaire (catégorie hiérarchique à 2 niveaux) — terminé |

**Échecs et reprises** : `architecte` a refusé de passer l'ADR en « Accepté » sur la base d'une validation relayée par la session principale ; le stagiaire ayant répondu directement au questionnaire, la session principale a passé l'ADR en « Accepté » et mis à jour `.claude/MEMORY.md`.

## Fichier(s) modifié(s)

- `docs/architecture/database-schema.md` — créé
- `docs/architecture/decisions/0001-modele-de-donnees.md` — créé
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-03_10-45_Etape-4-conception-modele-de-donnees.md` — créé

## Résumé des changements

- Modèle : `Category` (hiérarchique : nom, slug, description, position, parent), `Product` (catégorie, nom, slug, description, marque, `itemCondition`, année, `priceInCents`, `stock`, `active`, `imageFilename` + `imageFile` Vich, horodatages), `User` (table `app_user`), `Order` (table `customer_order`, référence `CS-AAAAMMJJ-XXXXXX`, `status`, `totalInCents`, `paymentReference`, adresse embarquée `ShippingAddress`, `paidAt`), `OrderItem` (`readOnly`, snapshot).
- UUIDv7 pour toutes les entités (`BINARY(16)` sur MariaDB) ; montants en centimes `INT UNSIGNED` TTC ; enums `OrderStatus` et `ProductCondition` (`new`, `used`, `vintage`) en `VARCHAR(20)`.
- Noms évitant les mots réservés SQL : `customer_order`, `app_user`, `itemCondition`.
- Points relevés : `setStatus()` public obligatoire pour le marking store `method` (marqué `@internal`, à garder par un test) ; Vich `delete_on_update` / `delete_on_remove` à `false` pour préserver les images des commandes passées ; paramètres UUID à typer dans les requêtes ; décrément de stock atomique (étape 10).
- Choix du stagiaire (questionnaire) : catégorie **hiérarchique** (2 niveaux max, `parent` en `RESTRICT`, slug unique global, produits rattachés aux sous-catégories uniquement), états `new`/`used`/`vintage`, Vich `delete_on_update`/`delete_on_remove` à `false`, autres recommandations acceptées. ADR 0001 passé au statut « Accepté ».
- Arborescence de démo : Clarinettes › Sib, La, Basses ; Saxophones › Soprano, Alto, Ténor, Baryton ; Accessoires › Becs, Anches, Ligatures, Étuis, Entretien.
- Plan d'implémentation `dev-symfony` → `migrations` → `testeur` → `verificateur` rédigé.

## Raison

Étape 4 de `PLAN.md` : le modèle de données est structurant pour le panier, le workflow, le paiement, le back-office et les fixtures ; il doit être validé par le stagiaire avant implémentation.

## Vérification

Sans objet (documentation uniquement, aucun code modifié).

## Mémoire

`.claude/MEMORY.md` mis à jour : décision « proposée, en attente de validation » (par `architecte`), point ouvert sur la catégorie complété, « Point de reprise ».

## Message de commit proposé

```
docs: conception du modèle de données (schéma BDD et ADR 0001)
```
