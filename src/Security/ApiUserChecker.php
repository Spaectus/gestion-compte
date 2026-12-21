<?php

namespace App\Security;

use League\Bundle\OAuth2ServerBundle\Security\User\ClientCredentialsUser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The user checker of the API firewall.
 *
 * A token of the client_credentials grant belongs to no member: the bundle
 * gives it a stand-in user (the client). It opens nothing of the API, which
 * acts for a member (password or authorization code grant): as when the token
 * had no user at all, the request is refused as not authenticated (401), not
 * as forbidden.
 */
class ApiUserChecker implements UserCheckerInterface
{
    public function __construct(
        #[Autowire(service: 'security.user_checker')]
        private readonly UserCheckerInterface $inner,
    ) {}

    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof ClientCredentialsUser) {
            throw new CustomUserMessageAuthenticationException('This token belongs to no member.');
        }

        $this->inner->checkPreAuth($user);
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $this->inner->checkPostAuth($user, $token); // @phpstan-ignore arguments.count (the token is documented, not yet declared, by the interface)
    }
}
