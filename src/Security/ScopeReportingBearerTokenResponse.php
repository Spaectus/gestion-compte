<?php

namespace App\Security;

use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\ResponseTypes\BearerTokenResponse;

/**
 * The answer of the token endpoint, with the scopes the token was given
 * ("scope", RFC 6749 5.1) as the former OAuth2 server did: the tools read it
 * to know what they got when they asked for none.
 */
class ScopeReportingBearerTokenResponse extends BearerTokenResponse
{
    /**
     * @return array<string, string>
     */
    protected function getExtraParams(AccessTokenEntityInterface $accessToken): array
    {
        return ['scope' => implode(' ', array_map(static fn(ScopeEntityInterface $scope): string => $scope->getIdentifier(), $accessToken->getScopes()))];
    }
}
