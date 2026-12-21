<?php

namespace App\EventListener;

use League\Bundle\OAuth2ServerBundle\Event\UserResolveEvent;
use League\Bundle\OAuth2ServerBundle\OAuth2Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The password grant of the OAuth2 server (POST /oauth/v2/token with
 * grant_type=password): finds the member by the username and checks the
 * password the way the login form does. Without a user, the server answers
 * invalid_grant.
 */
#[AsEventListener(event: OAuth2Events::USER_RESOLVE)]
class OAuthUserResolveListener
{
    public function __construct(
        #[Autowire(service: 'fos_user.user_provider.username')]
        private readonly UserProviderInterface $userProvider,
        private readonly PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {}

    public function __invoke(UserResolveEvent $event): void
    {
        try {
            $user = $this->userProvider->loadUserByIdentifier($event->getUsername());
        } catch (UserNotFoundException) {
            return;
        }

        if (!$user instanceof PasswordAuthenticatedUserInterface || null === $user->getPassword()) {
            return;
        }

        if ($this->passwordHasherFactory->getPasswordHasher($user)->verify($user->getPassword(), $event->getPassword())) {
            $event->setUser($user);
        }
    }
}
