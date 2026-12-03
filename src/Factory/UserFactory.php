<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * Fabrique d'utilisateurs. Le mot de passe est haché par le hasher Symfony.
 * Mot de passe de DEV commun à tous les comptes de démo : « password » (jamais en production).
 *
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public const MOT_DE_PASSE_DEV = 'password';

    /** Haché une seule fois : inutile de recalculer le même hash pour chaque compte de démo. */
    private static ?string $hashDev = null;

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
        parent::__construct();
    }

    public static function class(): string
    {
        return User::class;
    }

    public function admin(): static
    {
        return $this->with(['roles' => ['ROLE_ADMIN']]);
    }

    protected function defaults(): array|callable
    {
        return [
            'email' => self::faker()->unique()->safeEmail(),
            'firstName' => self::faker()->firstName(),
            'lastName' => self::faker()->lastName(),
            'roles' => [],
        ];
    }

    protected function initialize(): static
    {
        return $this->afterInstantiate(function (User $utilisateur): void {
            // Un mot de passe explicite (haché) fourni via « password » est conservé.
            if ('' === $utilisateur->getPassword()) {
                self::$hashDev ??= $this->hasher->hashPassword($utilisateur, self::MOT_DE_PASSE_DEV);
                $utilisateur->setPassword(self::$hashDev);
            }
        });
    }
}
