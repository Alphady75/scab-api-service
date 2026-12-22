<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class CustomUserProvider implements UserProviderInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $repo = $this->entityManager->getRepository(User::class);

        // Recherche de l'utilisateur
        $user = $repo->findOneBy(['username' => $identifier]);

        if ($user) {
            return $user;
        }

        throw new UserNotFoundException(sprintf('User with identifier "%s" not found.', $identifier));
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
         /** @var \App\Entity\User $user */
        return $this->entityManager->getRepository(User::class)->find($user->getId());
    }

    public function supportsClass(string $class): bool
    {
        return $class === User::class || is_subclass_of($class, User::class);
    }
}
