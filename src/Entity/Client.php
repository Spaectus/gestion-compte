<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use League\Bundle\OAuth2ServerBundle\Model\AbstractClient;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use League\Bundle\OAuth2ServerBundle\ValueObject\Scope;

/**
 * An OAuth2 client: a service (or a tool of the cooperative) that asks the
 * application for tokens. The model, the secret (stored hashed), the grants,
 * the redirection URIs and the scopes come from league/oauth2-server-bundle;
 * the service it belongs to and the members who allowed it are ours.
 *
 * @ORM\Entity
 *
 * @ORM\Table(name="oauth2_client")
 */
class Client extends AbstractClient
{
    /**
     * The scope of the services that only log a member in: every client has
     * it until it is given a list of its own.
     */
    public const DEFAULT_SCOPE = 'oauth_login';

    /**
     * @ORM\Id
     *
     * @ORM\Column(name="identifier", type="string", length=80)
     */
    protected string $identifier;

    /**
     * @ORM\ManyToOne(targetEntity="Service", inversedBy="clients")
     *
     * @ORM\JoinColumn(name="service_id", referencedColumnName="id")
     */
    private $service;

    /**
     * Many Clients have Many Users.
     *
     * @ORM\ManyToMany(targetEntity="User", mappedBy="clients")
     */
    private $users;

    /**
     * @param null|string $identifier the public id of the client (what the services call client_id): random when omitted
     * @param null|string $secret     the secret, already hashed (see ClientController): none for a public client
     */
    public function __construct(string $name = '', ?string $identifier = null, ?string $secret = null)
    {
        parent::__construct($name, $identifier ?? bin2hex(random_bytes(16)), $secret);
        $this->users = new ArrayCollection();
        $this->setScopes(new Scope(self::DEFAULT_SCOPE));
    }

    /**
     * @return string the redirection URIs, separated by commas (what the form shows)
     */
    public function getUrls(): string
    {
        return implode(',', array_map('strval', $this->getRedirectUris()));
    }

    /**
     * @param string[] $uris
     */
    public function setRedirectUriStrings(array $uris): self
    {
        $this->setRedirectUris(...array_map(static fn(string $uri): RedirectUri => new RedirectUri($uri), array_values(array_filter(array_map('trim', $uris)))));

        return $this;
    }

    /**
     * @return string[] the names of the grants the client may use
     */
    public function getGrantNames(): array
    {
        return array_map('strval', $this->getGrants());
    }

    /**
     * @param string[] $grants
     */
    public function setGrantNames(array $grants): self
    {
        $this->setGrants(...array_map(static fn(string $grant): Grant => new Grant($grant), array_values($grants)));

        return $this;
    }

    /**
     * Set service.
     *
     * @return Client
     */
    public function setService(?Service $service = null)
    {
        $this->service = $service;

        return $this;
    }

    /**
     * Get service.
     *
     * @return null|Service
     */
    public function getService()
    {
        return $this->service;
    }

    /**
     * Add user.
     *
     * @return Client
     */
    public function addUser(User $user)
    {
        $this->users[] = $user;

        return $this;
    }

    /**
     * Remove user.
     */
    public function removeUser(User $user)
    {
        $this->users->removeElement($user);
    }

    /**
     * Get users.
     *
     * @return Collection
     */
    public function getUsers()
    {
        return $this->users;
    }

    /**
     * The scopes a token of this client may carry: never an empty list, for
     * the OAuth2 server lets a client without scope ask for any.
     *
     * @return string[]
     */
    public function getAllowedScopes(): array
    {
        return array_map('strval', $this->getScopes()) ?: [self::DEFAULT_SCOPE];
    }

    /**
     * @param string[] $scopes an empty list gives the login scope back
     */
    public function setAllowedScopes(array $scopes): self
    {
        $names = array_values(array_unique(array_filter($scopes))) ?: [self::DEFAULT_SCOPE];
        $this->setScopes(...array_map(static fn(string $scope): Scope => new Scope($scope), $names));

        return $this;
    }

    /**
     * Whether every scope of a request (separated by spaces) is one of the
     * client's. A request for no scope is always allowed: its token opens nothing.
     */
    public function allowsScope(?string $scope): bool
    {
        $requested = preg_split('/\s+/', trim((string) $scope), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return [] === array_diff($requested, $this->getAllowedScopes());
    }
}
