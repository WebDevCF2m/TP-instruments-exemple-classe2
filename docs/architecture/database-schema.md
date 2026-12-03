# Schéma de la base de données

> **Statut : proposé** — intègre les choix relayés du stagiaire (2026-12-03), en attente de sa confirmation directe (voir [ADR 0001](decisions/0001-modele-de-donnees.md)).
> Ce document décrit le modèle **cible** de l'étape 4 de `PLAN.md`. Tant que `src/Entity/` est vide, il s'agit de la spécification à implémenter.

Boutique de **clarinettes et saxophones** (instruments et matériel associé : becs, anches, ligatures, étuis, entretien), destinée aux passionnés et collectionneurs d'instruments rares.

## 1. Vue d'ensemble

```mermaid
erDiagram
    CATEGORY |o--o{ CATEGORY : "parent de (2 niveaux max)"
    CATEGORY ||--o{ PRODUCT : "classe (feuilles uniquement)"
    APP_USER ||--o{ CUSTOMER_ORDER : "passe"
    CUSTOMER_ORDER ||--|{ ORDER_ITEM : "contient"
    PRODUCT |o--o{ ORDER_ITEM : "référencé par (facultatif)"

    CATEGORY {
        binary16 id PK "UUIDv7"
        binary16 parent_id FK "nullable"
        varchar100 name "unique par parent"
        varchar120 slug UK "unique global"
        text description "nullable"
        smallint position
    }
    PRODUCT {
        binary16 id PK "UUIDv7"
        binary16 category_id FK
        varchar150 name
        varchar180 slug
        text description "nullable"
        varchar100 brand "nullable"
        varchar20 item_condition "enum ProductCondition"
        smallint manufacture_year "nullable"
        int price_in_cents "unsigned"
        int stock "unsigned"
        tinyint active
        varchar255 image_filename "nullable"
        datetime created_at
        datetime updated_at
    }
    APP_USER {
        binary16 id PK "UUIDv7"
        varchar180 email UK
        json roles
        varchar255 password "haché"
        varchar100 first_name
        varchar100 last_name
        datetime created_at
    }
    CUSTOMER_ORDER {
        binary16 id PK "UUIDv7"
        binary16 user_id FK
        varchar20 reference UK
        varchar20 status "enum OrderStatus"
        int total_in_cents "unsigned"
        varchar100 payment_reference UK "nullable"
        varchar150 shipping_full_name
        varchar255 shipping_street
        varchar20 shipping_postal_code
        varchar100 shipping_city
        char2 shipping_country_code
        datetime created_at
        datetime updated_at
        datetime paid_at "nullable"
    }
    ORDER_ITEM {
        binary16 id PK "UUIDv7"
        binary16 order_id FK
        binary16 product_id FK "nullable"
        varchar150 product_name "snapshot"
        varchar255 product_image "snapshot, nullable"
        int unit_price_in_cents "snapshot, unsigned"
        smallint quantity "unsigned"
    }
```

## 2. Conventions communes

| Règle | Application |
|---|---|
| Identifiants | **UUIDv7** pour **toutes** les entités (obligatoire pour `Product`, `Order`, `User` ; étendu à `Category` et `OrderItem` pour n'avoir qu'une convention). Propriété `private readonly Uuid $id`, générée dans le constructeur par `Uuid::v7()` (identifiant disponible avant le `flush`, utile aux tests et aux événements). Mapping : `#[ORM\Column(type: UuidType::NAME, unique: true)]`, sans `GeneratedValue`. |
| Stockage UUID | Sur MariaDB avec DBAL 4.6, le type Doctrine `uuid` de Symfony devient **`BINARY(16)`** (illisible dans phpMyAdmin, mais compact et indexable). Dans les requêtes DQL / QueryBuilder, passer le type : `->setParameter('id', $uuid, UuidType::NAME)` ; pour un `IN`, convertir avec `->toBinary()` et `ArrayParameterType::BINARY`. |
| Montants | `int` en **centimes**, colonne `INT UNSIGNED` (`options: ['unsigned' => true]`), suffixe `InCents`. **Aucun `float`**, ni en PHP ni en SQL. Prix **TTC**, devise unique **EUR** (pas de colonne devise). |
| Enums | `BackedEnum` de type `string`, colonne `VARCHAR(20)` avec `enumType:` (pas de type SQL `ENUM` natif : chaque ajout de valeur imposerait une migration `ALTER`). |
| Dates | `DATE_TIME_IMMUTABLE` (`DATETIME` SQL) ; `createdAt` fixé dans le constructeur, `updatedAt` mis à jour par `#[ORM\PreUpdate]` (`#[ORM\HasLifecycleCallbacks]`). |
| Noms de tables | `app_user` et `customer_order` : `USER` est un mot-clé et `ORDER` un mot **réservé** SQL ; on évite les guillemets obliques. De même, la propriété d'état d'un produit s'appelle `itemCondition` (`CONDITION` est réservé dans MariaDB). |
| Nommage | Stratégie Doctrine `underscore` (déjà configurée) : `priceInCents` → `price_in_cents`. |
| Validation | Contraintes `Symfony\Component\Validator\Constraints` en attributs sur les entités (formulaires EasyAdmin) **et** sur les DTO d'entrée `readonly class`. |

## 3. Entités

### 3.1 `Category` — table `category`

Catégorie **hiérarchique auto-référencée** (choix relayé du stagiaire, ADR 0001), **2 niveaux au maximum** : une catégorie racine (`parent = null`) et ses sous-catégories. Aucune extension d'arbre (pas de Gedmo Tree) : une simple relation `parent` / `children`.

| Champ | Type PHP | Type Doctrine / SQL | Contraintes | Justification |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | PK | Convention unique UUIDv7. |
| `parent` | `?Category` | ManyToOne (`inversedBy: 'children'`) → `parent_id BINARY(16)` | NULL, **`onDelete: RESTRICT`** | `null` = catégorie racine. |
| `children` | `Collection<Category>` | OneToMany inverse (`mappedBy: 'parent'`), `orderBy: ['position' => 'ASC']` | **aucune cascade** | Navigation et menu. |
| `name` | `string` | `string(100)` / `VARCHAR(100)` | NOT NULL ; `NotBlank`, `Length(max: 100)` ; **unique par parent** (`UniqueEntity(fields: ['parent', 'name'], ignoreNull: false)` + index unique `(parent_id, name)`) | Libellé court affiché sous son parent (« Alto » sous « Saxophones »). |
| `slug` | `string` | `string(120)` / `VARCHAR(120)` | NOT NULL, **unique global** ; `Regex('/^[a-z0-9-]+$/')`, `UniqueEntity('slug')` | URL `/categorie/{slug}` à un seul segment. Pour une sous-catégorie, slug préfixé par celui du parent (`saxophones-alto`), généré par `AsciiSlugger` (service) s'il est vide. |
| `description` | `?string` | `text` / `LONGTEXT` | NULL | Texte d'introduction de la page catégorie. |
| `position` | `int` | `smallint` / `SMALLINT` | NOT NULL, défaut `0` | Ordre d'affichage parmi les catégories de même parent. |
| `products` | `Collection<Product>` | OneToMany inverse (`mappedBy: 'category'`) | aucune cascade | Navigation uniquement. |

Méthodes utiles : `isRoot(): bool`, `isLeaf(): bool` (`children` vide), `getFullName(): string` (« Saxophones › Alto », aussi utilisé par `__toString()` pour EasyAdmin).

**Règles de la hiérarchie** (contrôlées par un `#[Assert\Callback]` sur `Category`, messages en français) :

1. **Profondeur 2 niveaux maximum** : si `parent !== null`, alors `parent->getParent()` doit être `null`, et une catégorie qui a des enfants ne peut pas recevoir de parent. Cette règle rend aussi les cycles impossibles (et une catégorie ne peut pas être son propre parent).
2. **Produits rattachés aux feuilles uniquement** : on ne peut pas donner de sous-catégorie à une catégorie qui contient déjà des produits ; symétriquement, `Product` vérifie (`#[Assert\Callback]`) que sa catégorie n'a pas d'enfants. Une racine sans enfant (cas limite) reste une feuille valide.
3. **Suppression : `RESTRICT`** sur `parent_id` (et sur `product.category_id`) : on ne supprime qu'une catégorie vide, sans enfants ni produits. `SET NULL` est écarté : il transformerait silencieusement des sous-catégories en racines (menu bouleversé, slugs préfixés devenus incohérents) ; `CASCADE` est écarté : il supprimerait des sous-catégories et bloquerait de toute façon sur les produits.

Limite connue : MariaDB admet plusieurs `NULL` dans un index unique, donc l'unicité du nom **entre racines** n'est garantie que par `UniqueEntity` (`ignoreNull: false`), pas par la base. Acceptable : les racines se gèrent uniquement dans le back-office.

**Arborescence de démo** (Story Foundry, étape 5) :

| Racine (`slug`) | Sous-catégories (`slug`) |
|---|---|
| Clarinettes (`clarinettes`) | Sib (`clarinettes-sib`), La (`clarinettes-la`), Basses (`clarinettes-basses`) |
| Saxophones (`saxophones`) | Soprano (`saxophones-soprano`), Alto (`saxophones-alto`), Ténor (`saxophones-tenor`), Baryton (`saxophones-baryton`) |
| Accessoires (`accessoires`) | Becs (`accessoires-becs`), Anches (`accessoires-anches`), Ligatures (`accessoires-ligatures`), Étuis (`accessoires-etuis`), Entretien (`accessoires-entretien`) |

Tous les produits de démo sont rattachés à une sous-catégorie (feuille).

### 3.2 `Product` — table `product`

| Champ | Type PHP | Type Doctrine / SQL | Contraintes | Justification |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | PK | Imposé (UUIDv7) ; URL publique `/produit/{id}`. |
| `category` | `Category` | ManyToOne → `category_id BINARY(16)` | NOT NULL, `onDelete: RESTRICT` ; catégorie **feuille** obligatoire (`#[Assert\Callback]`) | Tout produit est classé dans une sous-catégorie ; on ne supprime pas une catégorie non vide. |
| `name` | `string` | `string(150)` | NOT NULL ; `NotBlank`, `Length(max: 150)` | Ex. « Selmer Mark VI alto 1962 ». |
| `slug` | `string` | `string(180)` | NOT NULL, **non unique** | Purement cosmétique (`/produit/{id}/{slug}`) : l'UUID reste la clé d'accès. Généré depuis `name`. |
| `description` | `?string` | `text` | NULL | Fiche détaillée (historique, état, numéro de série…). |
| `brand` | `?string` | `string(100)` | NULL ; `Length(max: 100)` | Buffet Crampon, Selmer, Yamaha, Vandoren… Simple texte (pas d'entité `Brand` : pas de besoin de page marque à ce stade). |
| `itemCondition` | `ProductCondition` | `string(20)`, `enumType: ProductCondition` | NOT NULL, défaut `new` | État : neuf / occasion / vintage, critère essentiel pour des collectionneurs. |
| `manufactureYear` | `?int` | `smallint` / `SMALLINT` | NULL ; `Range(min: 1800, max: année courante)` | Année de fabrication (instruments vintage). |
| `priceInCents` | `int` | `integer` / `INT UNSIGNED` | NOT NULL ; `Positive` | Prix TTC en centimes. `INT UNSIGNED` va jusqu'à ~42,9 M€ : suffisant même pour des instruments rares. |
| `stock` | `int` | `integer` / `INT UNSIGNED` | NOT NULL, défaut `0` ; `PositiveOrZero` | Souvent `1` pour une pièce de collection. Décrémenté **uniquement** par le subscriber de `workflow.order_process.completed.pay`. |
| `active` | `bool` | `boolean` / `TINYINT(1)` | NOT NULL, défaut `true` | Retirer un produit du catalogue **sans le supprimer** (préserve l'historique). |
| `imageFilename` | `?string` | `string(255)` / `VARCHAR(255)` | NULL | Nom du fichier dans `public/uploads/products/` (jamais de BLOB). Rempli par Vich. |
| `imageFile` | `?File` | **non mappé** | `Image(maxSize: '2M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'])` | `#[Vich\UploadableField(mapping: 'products', fileNameProperty: 'imageFilename')]`. Son setter met à jour `updatedAt` (sinon Doctrine ne détecte aucun changement et Vich n'enregistre pas le fichier). |
| `createdAt` | `\DateTimeImmutable` | `datetime_immutable` | NOT NULL | Constructeur. |
| `updatedAt` | `\DateTimeImmutable` | `datetime_immutable` | NOT NULL | `PreUpdate` + setter de `imageFile`. |

Attribut de classe : `#[Vich\Uploadable]` (espace de noms `Vich\UploaderBundle\Mapping\Attribute` en Vich 3).

### 3.3 `User` — table `app_user`

Généré par `make:user` puis complété. Implémente `UserInterface` et `PasswordAuthenticatedUserInterface`.

| Champ | Type PHP | Type Doctrine / SQL | Contraintes | Justification |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | PK | Imposé. |
| `email` | `string` | `string(180)` | NOT NULL, **unique** ; `NotBlank`, `Email` ; `UniqueEntity('email')` | Identifiant de connexion. |
| `roles` | `list<string>` | `json` | NOT NULL | `ROLE_USER` ajouté par `getRoles()`, `ROLE_ADMIN` pour le back-office. |
| `password` | `string` | `string(255)` | NOT NULL | Hash uniquement (hasher `auto`) ; jamais le mot de passe en clair. |
| `firstName` | `string` | `string(100)` | NOT NULL ; `NotBlank` | Salutation dans l'email de confirmation. |
| `lastName` | `string` | `string(100)` | NOT NULL ; `NotBlank` | Idem. |
| `createdAt` | `\DateTimeImmutable` | `datetime_immutable` | NOT NULL | Constructeur. |
| `orders` | `Collection<Order>` | OneToMany inverse | aucune cascade | « Mes commandes ». |

**Pas d'adresse sur `User`** dans cette version : l'adresse de livraison est saisie au checkout et figée dans la commande (§3.4). Pré-remplissage possible depuis la dernière commande.

### 3.4 `Order` — table `customer_order`

| Champ | Type PHP | Type Doctrine / SQL | Contraintes | Justification |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | PK | Imposé ; URL `/commande/{id}` et page de paiement factice. |
| `user` | `User` | ManyToOne → `user_id` | NOT NULL, `onDelete: RESTRICT` | Commande réservée aux clients connectés ; on n'efface pas un client qui a commandé (anonymisation éventuelle plus tard). |
| `reference` | `string` | `string(20)` | NOT NULL, **unique** | Référence lisible `CS-AAAAMMJJ-XXXXXX` (6 caractères base32 Crockford aléatoires), produite par un service `OrderReferenceGenerator` ; l'index unique garantit l'absence de doublon (nouvel essai en cas de collision). Pas de compteur séquentiel (concurrence). |
| `status` | `OrderStatus` | `string(20)`, `enumType: OrderStatus` | NOT NULL, défaut `cart` | Marquage du workflow `order_process` (`marking_store: { type: method, property: status }`). |
| `totalInCents` | `int` | `integer` / `INT UNSIGNED` | NOT NULL | Somme des lignes, recalculée par `addItem()` ; dénormalisée pour les listes et l'email. Frais de port : 0 (hors périmètre). |
| `paymentReference` | `?string` | `string(100)` | NULL, **unique** | Identifiant côté passerelle (factice aujourd'hui, session Stripe demain) ; permet de retrouver la commande depuis un webhook. |
| `shippingAddress` | `ShippingAddress` | `#[ORM\Embedded(columnPrefix: 'shipping_')]` | voir §3.6 | Copie figée de l'adresse au moment de la commande. |
| `items` | `Collection<OrderItem>` | OneToMany (`mappedBy: 'order'`, `cascade: ['persist']`) | ≥ 1 ligne (`Count(min: 1)`) | Lignes de commande. |
| `createdAt` | `\DateTimeImmutable` | `datetime_immutable` | NOT NULL | Constructeur. |
| `updatedAt` | `\DateTimeImmutable` | `datetime_immutable` | NOT NULL | `PreUpdate` (chaque transition modifie `status`). |
| `paidAt` | `?\DateTimeImmutable` | `datetime_immutable` | NULL | Renseigné par le subscriber de la transition `pay`. |

**Règle du statut (CLAUDE.md §4.3).** Le `MethodMarkingStore` de Symfony 7.4 exige un **setter public** : `setStatus(OrderStatus $status, array $context = []): void` (il accepte une `BackedEnum` et la reconstruit avec `OrderStatus::from()`). Ce setter est réservé au marking store : docblock `@internal`, aucun appel dans `src/` ou `templates/`, vérifié par un test (voir ADR §Conséquences). Le constructeur initialise `status = OrderStatus::Cart` (place initiale).

**Invariant d'entité.** `addItem()` lève une `\LogicException` si `status !== OrderStatus::Cart` : une fois la commande passée en `pending_payment`, ses lignes et son total sont figés.

### 3.5 `OrderItem` — table `order_item` (snapshot immuable)

`#[ORM\Entity(readOnly: true)]` : Doctrine ignore toute modification après insertion. Propriétés `private readonly`, **aucun setter**, valeurs copiées dans le constructeur (`new OrderItem(Order $order, Product $product, int $quantity)`).

| Champ | Type PHP | Type Doctrine / SQL | Contraintes | Justification |
|---|---|---|---|---|
| `id` | `Uuid` | `uuid` / `BINARY(16)` | PK | Convention unique. |
| `order` | `Order` | ManyToOne → `order_id` | NOT NULL, `onDelete: CASCADE` | Une ligne n'existe pas sans sa commande. |
| `product` | `?Product` | ManyToOne → `product_id` | **NULL**, `onDelete: SET NULL` | Lien conservé pour la décrémentation du stock et les statistiques ; l'historique ne dépend pas de lui. |
| `productName` | `string` | `string(150)` | NOT NULL | **Snapshot** de `Product::name`. |
| `productImage` | `?string` | `string(255)` | NULL | **Snapshot** de `Product::imageFilename` (voir l'avertissement Vich ci-dessous). |
| `unitPriceInCents` | `int` | `integer` / `INT UNSIGNED` | NOT NULL | **Snapshot** de `Product::priceInCents`. |
| `quantity` | `int` | `smallint` / `SMALLINT UNSIGNED` | NOT NULL ; `Positive` | Quantité achetée. |

Le total de ligne est calculé (`getLineTotalInCents(): int`), non stocké.

> **Avertissement Vich / snapshot.** Le mapping `products` a `delete_on_update: true` et `delete_on_remove: true` : remplacer ou supprimer l'image d'un produit **effacerait le fichier** référencé par `OrderItem::productImage`. Proposition (ADR 0001, choix relayé du stagiaire) : ces deux options passent à `false` (les noms `SmartUniqueNamer` ne s'écrasent jamais) et les gabarits prévoient une image de repli.

### 3.6 `ShippingAddress` — embeddable (pas de table)

`#[ORM\Embeddable]`, `final readonly class`, colonnes préfixées `shipping_` dans `customer_order`.

| Champ | Type PHP | Type Doctrine / SQL | Contraintes |
|---|---|---|---|
| `fullName` | `string` | `string(150)` | `NotBlank` |
| `street` | `string` | `string(255)` | `NotBlank` |
| `postalCode` | `string` | `string(20)` | `NotBlank` (texte : codes postaux non numériques possibles, ex. `1012 AB` aux Pays-Bas) |
| `city` | `string` | `string(100)` | `NotBlank` |
| `countryCode` | `string` | `string(2)` / `CHAR(2)` (`fixed: true`) | `Country` (ISO 3166-1 alpha-2) |

## 4. Énumérations (`src/Enum/`)

| Enum | Type | Cas (`valeur`) | Rôle |
|---|---|---|---|
| `App\Enum\OrderStatus` | `string` | `Cart` (`cart`), `PendingPayment` (`pending_payment`), `Paid` (`paid`), `Shipped` (`shipped`), `Cancelled` (`cancelled`), `Refunded` (`refunded`) | Places du workflow `order_process` (valeurs = noms des places). Aucune logique de transition dans l'enum. |
| `App\Enum\ProductCondition` | `string` | `New` (`new`), `Used` (`used`), `Vintage` (`vintage`) | État du produit. |

Les deux enums implémentent `Symfony\Contracts\Translation\TranslatableInterface` (libellés `order_status.paid`, `product_condition.vintage`…), ce qui prépare la traduction anglais / néerlandais sans changer le schéma.

## 5. Relations

| Relation | Cardinalité | Côté propriétaire | Cascade ORM | `ON DELETE` SQL |
|---|---|---|---|---|
| `Category.parent` → `Category` | N:1, facultatif (inverse `Category.children`) | `Category` (enfant) | aucune | `RESTRICT` |
| `Product.category` → `Category` | N:1 | `Product` | aucune | `RESTRICT` |
| `Order.user` → `User` | N:1 | `Order` | aucune | `RESTRICT` |
| `OrderItem.order` → `Order` | N:1 (inverse `Order.items`) | `OrderItem` | `persist` depuis `Order` | `CASCADE` |
| `OrderItem.product` → `Product` | N:1, facultatif | `OrderItem` | aucune | `SET NULL` |

## 6. Index et contraintes d'unicité

| Table | Nom | Colonnes | Type | Usage |
|---|---|---|---|---|
| `category` | `uniq_category_slug` | `slug` | UNIQUE (global) | Route `/categorie/{slug}`. |
| `category` | `uniq_category_parent_name` | `parent_id`, `name` | UNIQUE | Pas de doublon de nom sous un même parent (racines : voir `UniqueEntity`) ; sert aussi d'index de clé étrangère. |
| `category` | `idx_category_parent_position` | `parent_id`, `position` | INDEX | Menu : racines puis enfants triés par position. |
| `product` | `idx_product_category_active` | `category_id`, `active` | INDEX | Liste du catalogue filtrée par catégorie ; sert aussi d'index de clé étrangère. |
| `product` | `idx_product_active` | `active` | INDEX | Catalogue complet (produits actifs). |
| `app_user` | `uniq_user_email` | `email` | UNIQUE | Connexion, unicité du compte. |
| `customer_order` | `uniq_order_reference` | `reference` | UNIQUE | Recherche par référence (client, back-office). |
| `customer_order` | `uniq_order_payment_reference` | `payment_reference` | UNIQUE (NULL multiples admis) | Retour de passerelle / webhook. |
| `customer_order` | `idx_order_user_created` | `user_id`, `created_at` | INDEX | « Mes commandes » triées par date. |
| `customer_order` | `idx_order_status` | `status` | INDEX | Filtres du back-office. |
| `order_item` | (FK) | `order_id` | INDEX | Créé automatiquement par la clé étrangère. |
| `order_item` | (FK) | `product_id` | INDEX | Créé automatiquement par la clé étrangère. |

Le tri chronologique des produits peut s'appuyer sur la clé primaire (UUIDv7 ordonné dans le temps).

## 6 bis. Hiérarchie : requêtes, back-office et fixtures

**Catalogue — produits d'une catégorie et de ses sous-catégories.** La profondeur étant limitée à 2, une seule requête sans récursion suffit (`ProductRepository::findActiveByCategory(Category $category)`) :

```php
$this->createQueryBuilder('p')
    ->join('p.category', 'c')
    ->leftJoin('c.parent', 'cp')
    ->where('p.active = true')
    ->andWhere('c = :category OR cp = :category')
    ->setParameter('category', $category) // entité passée telle quelle : Doctrine convertit son UUID
    ->orderBy('p.id', 'DESC');
```

Une racine (« Saxophones ») affiche donc tous les produits de ses sous-catégories ; une feuille (« Alto ») les siens.

**Menu.** `CategoryRepository::findRootsWithChildren()` : racines (`parent IS NULL`) triées par `position`, avec `leftJoin('r.children', 'ch')->addSelect('ch')` pour éviter les requêtes N+1.

**EasyAdmin (étape 11).**
- `CategoryCrudController` : `AssociationField::new('parent')` restreint aux racines (`setQueryBuilder` : `entity.parent IS NULL`, en excluant la catégorie éditée) ; affichage par `getFullName()` ; action « Supprimer » désactivée (ou message flash) si la catégorie a des enfants ou des produits, plutôt que de laisser remonter l'erreur `RESTRICT`.
- `ProductCrudController` : `AssociationField::new('category')` restreint aux feuilles (`entity.children IS EMPTY`), libellé « Racine › Feuille ».

**Fixtures (étape 5).** `CategoryFactory` ; la Story crée d'abord les racines, puis les sous-catégories avec `parent`, puis les produits avec une sous-catégorie cohérente (une anche Vandoren dans `accessoires-anches`, un Mark VI dans `saxophones-alto`…).

## 7. Préparation de la traduction (non implémentée)

- **Textes d'interface** : clés `|trans` dans Twig dès l'étape 6 (`translations/messages.fr.yaml`), libellés d'enums via `TranslatableInterface`.
- **Contenus** (`Category.name/description`, `Product.name/description`) : plus tard, entités dédiées `CategoryTranslation` / `ProductTranslation` (`locale CHAR(2)`, champs traduits, unicité `(parent_id, locale)`), les colonnes actuelles restant la version **française de référence** et le repli. Aucun changement destructif du schéma actuel.
- `OrderItem.productName` reste la valeur figée dans la langue d'achat.
