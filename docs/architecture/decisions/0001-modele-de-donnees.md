# ADR 0001 — Modèle de données de la boutique (étape 4)

- **Statut :** Accepté (2026-12-03) — choix validés par le stagiaire : catégorie hiérarchique (2 niveaux), états `new`/`used`/`vintage`, Vich sans suppression des fichiers, autres recommandations acceptées
- **Date :** 2026-12-03
- **Auteur :** agent `architecte`
- **Détail du schéma :** [`../database-schema.md`](../database-schema.md)

## Contexte

L'étape 4 de `PLAN.md` fixe le modèle de données d'une boutique factice de **clarinettes et saxophones** (instruments et matériel associé), destinée aux passionnés et collectionneurs d'instruments rares, avec une traduction future en anglais et néerlandais.

Contraintes imposées (`CLAUDE.md` §4, cahier des charges §4) :

- entités minimales `User`, `Product`, `Order`, `OrderItem` ; catégorie ou type d'instrument **à décider** ;
- UUIDv7 (type Doctrine `uuid`) pour `Product`, `Order`, `User` ;
- montants en centimes `int`, jamais `float` ;
- `imageFilename` en `VARCHAR(255)`, jamais de BLOB ; upload par VichUploader (mapping `products` existant) ;
- `OrderItem` immuable, copie `productName`, `productImage`, `unitPriceInCents` ;
- statut porté par `App\Enum\OrderStatus` (BackedEnum), modifié **uniquement** par le workflow `order_process` (`state_machine`) ;
- migrations Doctrine uniquement ; aucune dépendance supplémentaire non nécessaire.

Le modèle doit servir les étapes suivantes : catalogue avec filtres (6), panier Live en session `[productUuid => quantity]` (8), commande + workflow (9), paiement factice derrière `PaymentGatewayInterface` puis Stripe (10), back-office EasyAdmin (11), traduction (plus tard).

Versions installées pertinentes : Doctrine ORM 3.8 / DBAL 4.6, MariaDB 11.4, Symfony Workflow 7.4 (support des `BackedEnum` dans `MethodMarkingStore`), VichUploader 3.0 (attributs `Vich\UploaderBundle\Mapping\Attribute`).

## Options étudiées

### 1. Catégorie / type d'instrument

| | A. Enum PHP sur `Product` | B. Entité `Category` à plat | C. Entité `Category` hiérarchique (`parent` auto-référencé) |
|---|---|---|---|
| Filtres catalogue | Simples, liste figée dans le code. | Simples, URL `/categorie/{slug}`. | « Saxophones » doit inclure ses sous-catégories : simple si la profondeur est bornée. |
| EasyAdmin | `ChoiceField`, aucune gestion par l'admin. | CRUD + `AssociationField`. | CRUD avec choix du parent (à restreindre). |
| Évolution du catalogue | Migration de code à chaque famille. | Données. | Données. |
| Navigation | Une seule liste. | Une seule liste. | Menu à deux niveaux (famille › type), naturel pour clarinettes Sib / La / basses, saxophones soprano → baryton, accessoires. |
| Fixtures | Rien. | Liste fixe. | Arbre à construire (racines puis enfants). |

L'architecte recommandait B ; **le choix relayé du stagiaire est C**, pour offrir dès maintenant une navigation par famille puis par type d'instrument.

### 2. Comportement à la suppression d'un parent

- `CASCADE` : supprime les sous-catégories (perte de données), puis échoue de toute façon sur les produits.
- `SET NULL` : transforme silencieusement les sous-catégories en racines (menu bouleversé, slugs préfixés incohérents).
- **`RESTRICT`** : on ne supprime qu'une catégorie vide ; l'administrateur réorganise explicitement.

### 3. Unicité du slug

- Par parent (`(parent_id, slug)`) : impose une URL à deux segments `/categorie/{parent}/{slug}` et deux recherches.
- **Globale** : URL à un segment, recherche directe par slug ; les sous-catégories portent un slug préfixé (`saxophones-alto`).

### 4. Rattachement des produits

- N'importe quel niveau : un produit classé dans « Saxophones » sans type précis, filtres ambigus.
- **Feuilles uniquement** : classement toujours précis ; les racines agrègent leurs enfants.

### 5. Autres options

- Adresse : champs sur `User` / entité `Address` / **embeddable figé dans `Order`**.
- Identifiants non imposés : entier / **UUIDv7 partout**.
- Enums : `ENUM` SQL natif / **`VARCHAR(20)` + `enumType`**.
- Référence de commande : compteur séquentiel / **date + aléatoire sous index unique**.

## Décision

1. **Catégorie hiérarchique auto-référencée (option C)**, sans extension d'arbre (pas de Gedmo) : `Category.parent` ManyToOne nullable vers `Category`, `Category.children` OneToMany inverse trié par `position`, sans cascade.
   - **Profondeur : 2 niveaux maximum** (racine › sous-catégorie), contrôlée par un `#[Assert\Callback]` : le parent d'une catégorie doit être une racine, et une catégorie qui a des enfants ne peut pas recevoir de parent. Cela exclut aussi tout cycle.
   - **Suppression : `ON DELETE RESTRICT`** sur `parent_id` (comme sur `product.category_id`).
   - **Slug unique global**, préfixé par le slug du parent pour les sous-catégories ; **nom unique par parent** (`UniqueEntity(['parent', 'name'], ignoreNull: false)` + index unique `(parent_id, name)`).
   - **Produits rattachés aux feuilles uniquement** (`#[Assert\Callback]` sur `Product`) ; on ne peut pas ajouter d'enfant à une catégorie qui contient des produits.
   - **Filtre catalogue** : une seule requête sans récursion (`c = :cat OR c.parent = :cat`), possible grâce à la profondeur bornée.
   - **Arborescence de démo** : Clarinettes › Sib, La, Basses ; Saxophones › Soprano, Alto, Ténor, Baryton ; Accessoires › Becs, Anches, Ligatures, Étuis, Entretien.
2. **Entités** : `Category`, `Product`, `User` (table `app_user`), `Order` (table `customer_order`), `OrderItem`, embeddable `ShippingAddress` ; enums `OrderStatus` et `ProductCondition` (`new`, `used`, `vintage` — pas de `restored`).
3. **`Product`** : nom, slug cosmétique (non unique, l'UUID reste la clé d'URL), description, marque (texte libre), état (`itemCondition`, car `CONDITION` est réservé), année de fabrication, prix TTC en centimes (`INT UNSIGNED`), stock (`INT UNSIGNED`), `active` (désactivation plutôt que suppression), `imageFilename` + `imageFile` Vich non mappé, `createdAt` / `updatedAt`. Une seule image par produit.
4. **UUIDv7 pour toutes les entités**, généré dans le constructeur (`Uuid::v7()`), stocké en `BINARY(16)` par DBAL 4 sur MariaDB.
5. **Enums en `VARCHAR(20)` + `enumType`**.
6. **`Order`** : référence `CS-AAAAMMJJ-XXXXXX` unique (service `OrderReferenceGenerator`), `status` `OrderStatus` (défaut `cart`), `totalInCents`, `paymentReference` nullable unique, adresse embarquée `ShippingAddress`, `createdAt` / `updatedAt` / `paidAt`. **Commande réservée aux utilisateurs connectés** (`user` non nul, `RESTRICT`). **Prix TTC, sans frais de port ni ventilation de TVA.** Pas d'adresse enregistrée sur `User`.
7. **Workflow** : `marking_store: { type: method, property: status }`, avec un setter public `setStatus(OrderStatus $status, array $context = [])` exigé par `MethodMarkingStore`, marqué `@internal` et réservé au workflow. Noms de transitions suggérés pour l'étape 9 (à confirmer alors) : `checkout`, `pay` (**nom imposé**), `cancel`, `ship`, `refund`. L'échec de paiement ne déclenche aucune transition.
8. **`OrderItem`** : `#[ORM\Entity(readOnly: true)]`, propriétés `readonly`, aucun setter, snapshot copié dans le constructeur ; `product` nullable `ON DELETE SET NULL`.
9. **Vich** : `delete_on_update: false` et `delete_on_remove: false` sur le mapping `products`, pour que `OrderItem::productImage` ne pointe jamais vers un fichier supprimé.
10. **Traduction** : aucune colonne de traduction maintenant ; libellés d'enums via `TranslatableInterface`, clés `|trans` dans Twig ; plus tard, entités `ProductTranslation` / `CategoryTranslation` (sans bundle tiers), le français restant la langue de référence et de repli.

## Conséquences

**Positives**

- Règles imposées respectées et vérifiables : aucun `float`, UUIDv7 partout, snapshot garanti à trois niveaux (constructeur, `readonly`, `readOnly` Doctrine).
- Navigation à deux niveaux adaptée au domaine, gérée par les données dans EasyAdmin, sans dépendance supplémentaire ni requête récursive.
- L'historique des commandes est indépendant des produits (nom, prix, image, adresse figés) ; un produit se désactive au lieu d'être supprimé.
- `paymentReference` et l'adresse embarquée préparent le passage à Stripe sans changement de schéma.

**Négatives / points de vigilance**

- Les règles de hiérarchie (profondeur, feuilles) sont applicatives : elles ne valent que si l'on passe par le validateur (formulaires EasyAdmin, fixtures via factories). Les fixtures doivent donc respecter l'arbre, et des tests unitaires couvrent les callbacks.
- Unicité du nom **entre racines** non garantie par MariaDB (plusieurs `NULL` admis dans un index unique) : seul `UniqueEntity` la contrôle.
- Passer à 3 niveaux plus tard demanderait de revoir la requête de filtre (ou d'ajouter un chemin matérialisé) : ce n'est pas prévu.
- EasyAdmin doit restreindre les listes (parents = racines, catégories de produit = feuilles) et masquer la suppression des catégories non vides, sinon l'administrateur voit une erreur de contrainte.
- `BINARY(16)` : identifiants illisibles dans phpMyAdmin ; il faut typer les paramètres (`UuidType::NAME`, ou `toBinary()` + `ArrayParameterType::BINARY` pour un `IN`), notamment dans `CartService` (étape 8).
- Setter public `setStatus()` exigé par le workflow : la règle « jamais de `setStatus()` manuel » repose sur la convention, un docblock `@internal` et **un test** qui échoue si `->setStatus(` apparaît dans `src/` ou `templates/`.
- Les fichiers images remplacés ne sont plus supprimés automatiquement : accumulation possible dans `public/uploads/products/` (acceptable en bac à sable).
- Stock : la décrémentation (étape 10) devra être atomique (`UPDATE ... SET stock = stock - :q WHERE id = :id AND stock >= :q`, ou verrou pessimiste).
- Pas de frais de port ni de TVA détaillée : ajout possible plus tard par migration.
