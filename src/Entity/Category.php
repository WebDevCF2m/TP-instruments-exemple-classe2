<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Catégorie hiérarchique auto-référencée (2 niveaux maximum : racine › sous-catégorie).
 */
#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[ORM\Table(name: 'category')]
#[ORM\UniqueConstraint(name: 'uniq_category_slug', columns: ['slug'])]
#[ORM\UniqueConstraint(name: 'uniq_category_parent_name', columns: ['parent_id', 'name'])]
#[ORM\Index(name: 'idx_category_parent_position', columns: ['parent_id', 'position'])]
#[UniqueEntity(fields: ['parent', 'name'], message: 'Une catégorie portant ce nom existe déjà sous ce parent.', errorPath: 'name', ignoreNull: false)]
#[UniqueEntity(fields: ['slug'], message: 'Ce slug est déjà utilisé.')]
class Category implements \Stringable
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private readonly Uuid $id;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Category $parent = null;

    /** @var Collection<int, Category> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $children;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 100)]
    private string $name = '';

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Le slug est obligatoire.')]
    #[Assert\Length(max: 120)]
    #[Assert\Regex(pattern: '/^[a-z0-9-]+$/', message: 'Le slug ne peut contenir que des minuscules, des chiffres et des tirets.')]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 0])]
    private int $position = 0;

    /** @var Collection<int, Product> */
    #[ORM\OneToMany(targetEntity: Product::class, mappedBy: 'category')]
    private Collection $products;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->children = new ArrayCollection();
        $this->products = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getParent(): ?Category
    {
        return $this->parent;
    }

    public function setParent(?Category $parent): static
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /**
     * @return Collection<int, Product>
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    public function isRoot(): bool
    {
        return null === $this->parent;
    }

    public function isLeaf(): bool
    {
        return $this->children->isEmpty();
    }

    /**
     * Libellé complet : « Saxophones › Alto » (ou simplement le nom pour une racine).
     */
    public function getFullName(): string
    {
        return null === $this->parent ? $this->name : $this->parent->getName().' › '.$this->name;
    }

    public function __toString(): string
    {
        return $this->getFullName();
    }

    /**
     * Règles de la hiérarchie : 2 niveaux maximum et produits uniquement sur les feuilles.
     */
    #[Assert\Callback]
    public function validateHierarchy(ExecutionContextInterface $context): void
    {
        if (null === $this->parent) {
            return;
        }

        if ($this->parent === $this) {
            $context->buildViolation('Une catégorie ne peut pas être son propre parent.')
                ->atPath('parent')
                ->addViolation();

            return;
        }

        if (null !== $this->parent->getParent()) {
            $context->buildViolation('La hiérarchie est limitée à 2 niveaux : le parent doit être une catégorie racine.')
                ->atPath('parent')
                ->addViolation();
        }

        if (!$this->children->isEmpty()) {
            $context->buildViolation('Une catégorie qui possède des sous-catégories ne peut pas avoir de parent.')
                ->atPath('parent')
                ->addViolation();
        }

        if (!$this->parent->getProducts()->isEmpty()) {
            $context->buildViolation('Le parent choisi contient déjà des produits : on ne peut pas lui ajouter de sous-catégorie.')
                ->atPath('parent')
                ->addViolation();
        }
    }
}
